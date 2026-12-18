<?php

namespace App\Http\Controllers;

use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ResellerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SellerApplicationController extends Controller
{
    private const SELLER_TYPES = ['farmer', 'reseller'];

    private const OPERATING_DAYS = [
        'mon' => 'Senin',
        'tue' => 'Selasa',
        'wed' => 'Rabu',
        'thu' => 'Kamis',
        'fri' => 'Jumat',
        'sat' => 'Sabtu',
        'sun' => 'Minggu',
    ];

    public function create(Request $request): View
    {
        $user = $request->user();
        $profiles = [
            'farmer' => $user->farmerProfile,
            'reseller' => $user->resellerProfile,
        ];
        $roles = $user->roles()->whereIn('slug', self::SELLER_TYPES)->pluck('slug')->all();
        $inventorySummary = null;

        if ($roles !== []) {
            $farmerProfileId = in_array('farmer', $roles, true) ? $profiles['farmer']?->id : null;
            $resellerProfileId = in_array('reseller', $roles, true) ? $profiles['reseller']?->id : null;
            $products = Product::query();

            if ($farmerProfileId !== null && $resellerProfileId !== null) {
                $products->where(fn (Builder $query) => $query
                    ->where('farmer_profile_id', $farmerProfileId)
                    ->orWhere('reseller_profile_id', $resellerProfileId));
            } elseif ($farmerProfileId !== null) {
                $products->where('farmer_profile_id', $farmerProfileId);
            } elseif ($resellerProfileId !== null) {
                $products->where('reseller_profile_id', $resellerProfileId);
            } else {
                $products->whereIn('id', []);
            }

            $statusCounts = (clone $products)
                ->selectRaw('moderation_status, status, COUNT(*) AS aggregate')
                ->groupBy('moderation_status', 'status')
                ->get()
                ->groupBy(function ($row): string {
                    $status = in_array($row->status, ['suspended', 'archived'], true)
                        ? $row->status
                        : ($row->moderation_status ?? ($row->status === 'published' ? 'approved' : $row->status));

                    return $status;
                })
                ->map(fn ($rows): int => (int) $rows->sum('aggregate'));
            $activeProducts = (clone $products)
                ->where('moderation_status', 'approved')
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('expires_at', '>', now())
                ->whereColumn('stock_quantity', '>=', 'minimum_purchase_quantity');
            $stockProducts = (clone $activeProducts)
                ->with('category')
                ->orderByDesc('stock_quantity')
                ->limit(6)
                ->get(['id', 'category_id', 'name', 'unit_code', 'stock_quantity']);
            $statusLabels = [
                'draft' => 'Draft',
                'pending_review' => 'Menunggu review',
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
                'suspended' => 'Ditangguhkan',
                'archived' => 'Diarsipkan',
            ];

            $inventorySummary = [
                'total_products' => (int) $statusCounts->sum(),
                'active_products' => (int) (clone $activeProducts)->count(),
                'pending_reviews' => (int) $statusCounts->get('pending_review', 0),
                'total_active_stock' => (float) (clone $activeProducts)->sum('stock_quantity'),
                'stock_products' => $stockProducts,
                'max_stock' => (float) ($stockProducts->max(fn (Product $product) => (float) $product->stock_quantity) ?? 0),
                'status_breakdown' => collect($statusLabels)
                    ->map(fn (string $label, string $status) => [
                        'status' => $status,
                        'label' => $label,
                        'count' => (int) $statusCounts->get($status, 0),
                    ])
                    ->values(),
            ];
        }

        $availableTypes = array_values(array_filter(
            self::SELLER_TYPES,
            fn (string $type): bool => ! in_array($type, $roles, true)
                && ! in_array($profiles[$type]?->review_status, ['pending', 'approved'], true),
        ));
        $requestedType = $request->query('seller_type');
        $selectedType = in_array($requestedType, $availableTypes, true)
            ? $requestedType
            : ($availableTypes[0] ?? '');

        return view('dashboard.seller-application', [
            'user' => $user,
            'profiles' => $profiles,
            'availableTypes' => $availableTypes,
            'selectedType' => $selectedType,
            'operatingDays' => self::OPERATING_DAYS,
            'inventorySummary' => $inventorySummary,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $sellerType = $request->input('seller_type');
        $profile = in_array($sellerType, self::SELLER_TYPES, true)
            ? $this->profileQuery($sellerType)->where('user_id', $user->id)->first()
            : null;
        $existingRole = in_array($sellerType, self::SELLER_TYPES, true)
            && $user->roles()->where('slug', $sellerType)->exists();

        abort_if($existingRole || in_array($profile?->review_status, ['pending', 'approved'], true), 409);

        $validated = $request->validate([
            'seller_type' => ['required', Rule::in(self::SELLER_TYPES)],
            'seller_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s()-]{8,20}$/'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'village' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:2000'],
            'operating_days' => ['required', 'array', 'min:1'],
            'operating_days.*' => ['required', 'distinct', Rule::in(array_keys(self::OPERATING_DAYS))],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
            'store_image' => [
                $profile?->profile_image_path ? 'nullable' : 'required',
                'image',
                'mimes:jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $oldImagePath = $profile?->profile_image_path;
        $newImagePath = null;
        if ($request->hasFile('store_image')) {
            $newImagePath = $request->file('store_image')->store('seller-stores', 'public');
            if ($newImagePath === false) {
                throw new RuntimeException('Seller profile image could not be stored.');
            }
        }

        $attributes = [
            'description' => $validated['description'],
            'contact_email' => $validated['contact_email'] ?? null,
            'phone' => $validated['phone'],
            'province' => $validated['province'],
            'city' => $validated['city'],
            'district' => $validated['district'],
            'village' => $validated['village'],
            'address' => $validated['address'],
            'operating_days' => $validated['operating_days'],
            'opening_time' => $validated['opening_time'],
            'closing_time' => $validated['closing_time'],
            'profile_image_path' => $newImagePath ?? $oldImagePath,
            'review_status' => 'pending',
            'reviewed_at' => null,
            'reviewed_by' => null,
            'review_note' => null,
        ];

        try {
            DB::transaction(function () use ($sellerType, $user, $validated, $attributes): void {
                $attributes['user_id'] = $user->id;
                $attributes[$sellerType === 'farmer' ? 'farm_name' : 'store_name'] = $validated['seller_name'];
                $this->profileQuery($sellerType)->updateOrCreate(
                    ['user_id' => $user->id],
                    $attributes,
                );
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($oldImagePath !== null && $newImagePath !== null && $oldImagePath !== $newImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('seller.application.create')
            ->with('status', 'Pengajuan penjual berhasil dikirim dan sedang menunggu persetujuan admin.');
    }

    private function profileQuery(string $sellerType): \Illuminate\Database\Eloquent\Builder
    {
        return $sellerType === 'farmer'
            ? FarmerProfile::query()
            : ResellerProfile::query();
    }
}
