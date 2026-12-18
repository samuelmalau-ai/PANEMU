<?php

namespace App\Http\Controllers;

use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SellerManagementController extends Controller
{
    public function index(Request $request): View
    {
        $seller = $request->user();
        $this->ensureCanSell($seller);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(PurchaseRequest::STATUSES)],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
        ]);

        $baseQuery = PurchaseRequest::query()->where('seller_id', $seller->id);
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $requests = (clone $baseQuery)
            ->with(['buyer', 'items'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from_date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to_date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $term = '%'.addcslashes($search, '\\%_').'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->whereHas('buyer', fn (Builder $buyerQuery) => $buyerQuery->where('name', 'like', $term))
                        ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->where('product_name', 'like', $term));
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.seller-management.index', [
            'requests' => $requests,
            'statusCounts' => $statusCounts,
            'statusLabels' => PurchaseRequest::STATUS_LABELS,
            'filters' => $filters,
            'totalCount' => (int) $statusCounts->sum(),
        ]);
    }

    public function show(Request $request, PurchaseRequest $purchaseRequest): View
    {
        $seller = $request->user();
        $this->ensureCanSell($seller);
        abort_unless($purchaseRequest->seller_id === $seller->id, 404);
        $purchaseRequest->load(['buyer', 'items', 'statusHistory.actor']);

        return view('dashboard.seller-management.show', [
            'purchaseRequest' => $purchaseRequest,
            'statusLabels' => PurchaseRequest::STATUS_LABELS,
        ]);
    }

    public function updateStatus(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $seller = $request->user();
        $this->ensureCanSell($seller);
        $validated = $request->validate([
            'action' => ['required', Rule::in(['accept', 'reject', 'complete'])],
            'reason' => ['exclude_unless:action,reject', 'required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($seller, $purchaseRequest, $validated): void {
            $lockedRequest = PurchaseRequest::query()
                ->where('seller_id', $seller->id)
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->id);
            $nextStatus = match ($validated['action']) {
                'accept' => 'accepted',
                'reject' => 'rejected',
                'complete' => 'completed',
            };
            $allowedTransition = match ($validated['action']) {
                'accept', 'reject' => $lockedRequest->status === 'pending',
                'complete' => $lockedRequest->status === 'accepted',
            };

            if (! $allowedTransition) {
                throw ValidationException::withMessages([
                    'status' => 'Tindakan tersebut tidak tersedia untuk status permintaan saat ini.',
                ]);
            }

            $previousStatus = $lockedRequest->status;
            $lockedRequest->update(['status' => $nextStatus]);
            $lockedRequest->statusHistory()->create([
                'actor_user_id' => $seller->id,
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'note' => $validated['action'] === 'reject' ? trim($validated['reason']) : null,
            ]);
        });

        return redirect()
            ->route('seller.management.show', $purchaseRequest)
            ->with('status', match ($validated['action']) {
                'accept' => 'Permintaan diterima dan dicatat sebagai sedang diproses. Stok tidak direservasi.',
                'reject' => 'Permintaan ditolak dan alasan telah dicatat.',
                'complete' => 'Permintaan ditandai selesai.',
            });
    }

    private function ensureCanSell(User $user): void
    {
        abort_unless(
            $user->approvedSellerTypes() !== [],
            403,
            'Fitur penjualan hanya tersedia untuk akun Seller yang telah disetujui.',
        );
    }
}
