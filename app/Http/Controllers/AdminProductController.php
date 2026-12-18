<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductReviewedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminProductController extends Controller
{
    private const TABS = [
        'all' => 'Semua Produk',
        'pending_review' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    public function index(Request $request): View
    {
        $this->ensureAdministrator($request->user());
        $validated = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(array_keys(self::TABS))],
        ]);
        $status = $validated['status'] ?? 'all';

        $query = Product::query()
            ->with(['category', 'farmerProfile', 'resellerProfile', 'images'])
            ->latest();

        if ($status !== 'all') {
            $query->where('moderation_status', $status);
        }

        $counts = ['all' => Product::query()->count()];
        foreach (array_keys(self::TABS) as $tab) {
            if ($tab !== 'all') {
                $counts[$tab] = Product::query()->where('moderation_status', $tab)->count();
            }
        }

        return view('admin.products.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'activeStatus' => $status,
            'tabs' => self::TABS,
            'counts' => $counts,
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        $this->ensureAdministrator($request->user());
        $product->load([
            'category',
            'images',
            'farmerProfile.user',
            'resellerProfile.user',
            'moderationHistories.admin',
        ]);

        return view('admin.products.show', [
            'product' => $product,
            'sellerProfile' => $product->farmerProfile ?? $product->resellerProfile,
            'sellerType' => $product->farmerProfile !== null ? 'Petani' : 'Reseller',
        ]);
    }

    public function approve(Request $request, Product $product): RedirectResponse
    {
        $this->review($request, $product, 'approved');

        return redirect()
            ->route('admin.products.index', ['status' => 'pending_review'])
            ->with('status', 'Produk disetujui dan mulai tayang selama 7 hari.');
    }

    public function reject(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->review($request, $product, 'rejected', $validated['reason']);

        return redirect()
            ->route('admin.products.index', ['status' => 'pending_review'])
            ->with('status', 'Produk ditolak. Alasan penolakan dikirim kepada penjual.');
    }

    private function review(
        Request $request,
        Product $product,
        string $decision,
        ?string $reason = null,
    ): void {
        $admin = $request->user();
        $this->ensureAdministrator($admin);

        DB::transaction(function () use ($admin, $product, $decision, $reason): void {
            $lockedProduct = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            if ($lockedProduct->moderation_status !== 'pending_review') {
                throw ValidationException::withMessages([
                    'product' => 'Produk ini sudah pernah ditinjau.',
                ]);
            }

            $decidedAt = now();
            $attributes = [
                'moderation_status' => $decision,
                'status' => $decision === 'approved' ? 'published' : 'draft',
                'published_at' => $decision === 'approved' ? $decidedAt : null,
                'expires_at' => $decision === 'approved' ? $decidedAt->copy()->addDays(7) : null,
            ];
            $lockedProduct->forceFill($attributes)->save();

            $lockedProduct->moderationHistories()->create([
                'admin_id' => $admin->id,
                'decision' => $decision,
                'reason' => $reason,
                'decided_at' => $decidedAt,
            ]);

            if ($decision === 'approved') {
                $lockedProduct->listingHistory()->create([
                    'published_at' => $decidedAt,
                    'expires_at' => $decidedAt->copy()->addDays(7),
                ]);
            }

            $lockedProduct->loadMissing(['farmerProfile.user', 'resellerProfile.user']);
            $seller = $lockedProduct->farmerProfile?->user
                ?? $lockedProduct->resellerProfile?->user;

            if (! $seller instanceof User) {
                throw new \LogicException('Product owner could not be resolved for moderation notification.');
            }

            $seller->notify(new ProductReviewedNotification(
                $lockedProduct->id,
                $lockedProduct->name,
                $decision,
                $reason,
            ));
        });
    }

    private function ensureAdministrator(mixed $user): void
    {
        abort_unless($user instanceof User && $user->roles()->where('slug', 'admin')->exists(), 403);
    }
}
