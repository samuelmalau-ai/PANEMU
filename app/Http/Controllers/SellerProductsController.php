<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ResellerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class SellerProductsController extends Controller
{
    private const PRODUCT_TABS = [
        'all' => 'Semua Produk',
        'pending_review' => 'Menunggu Peninjauan',
        'active' => 'Disetujui / Aktif',
        'expired' => 'Kedaluwarsa',
        'rejected' => 'Ditolak',
    ];

    private const UNIT_LABELS = [
        'kg' => 'Kilogram (kg)',
        'g' => 'Gram (g)',
        'ton' => 'Ton (ton)',
        'pcs' => 'Pcs / Satuan (pcs)',
        'ikat' => 'Ikat (ikat)',
        'karung' => 'Karung (karung)',
        'dus' => 'Dus / Kotak (dus)',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $sellerTypes = $this->sellerTypes($user);
        abort_if($sellerTypes === [], 403);

        $sellerType = $request->query('seller_type');
        if (! in_array($sellerType, $sellerTypes, true)) {
            $sellerType = $sellerTypes[0];
        }

        $profile = $sellerType === 'farmer'
            ? $user->farmerProfile
            : $user->resellerProfile;
        $status = $request->query('status', 'all');
        if (! array_key_exists($status, self::PRODUCT_TABS)) {
            $status = 'all';
        }

        $query = $profile
            ? $profile->products()->with(['category', 'images', 'moderationHistories'])
            : Product::query()->whereRaw('1 = 0');

        $now = now();
        match ($status) {
            'pending_review' => $query->where('moderation_status', 'pending_review'),
            'active' => $query->where('moderation_status', 'approved')
                ->where('status', 'published')
                ->where('expires_at', '>', $now),
            'expired' => $query->where('moderation_status', 'approved')
                ->where('status', 'published')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', $now),
            'rejected' => $query->where('moderation_status', 'rejected'),
            default => null,
        };

        $products = $query->latest()->paginate(10)->withQueryString();
        $productCounts = [
            'all' => $profile?->products()->count() ?? 0,
            'pending_review' => $profile?->products()->where('moderation_status', 'pending_review')->count() ?? 0,
            'active' => $profile?->products()
                ->where('moderation_status', 'approved')
                ->where('status', 'published')
                ->where('expires_at', '>', $now)
                ->count() ?? 0,
            'expired' => $profile?->products()
                ->where('moderation_status', 'approved')
                ->where('status', 'published')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', $now)
                ->count() ?? 0,
            'rejected' => $profile?->products()->where('moderation_status', 'rejected')->count() ?? 0,
        ];

        return view('dashboard.seller-products', [
            'user' => $user,
            'sellerTypes' => $sellerTypes,
            'sellerType' => $sellerType,
            'profile' => $profile,
            'products' => $products,
            'activeStatus' => $status,
            'productTabs' => self::PRODUCT_TABS,
            'productCounts' => $productCounts,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $sellerTypes = $this->sellerTypes($user);
        abort_if($sellerTypes === [], 403);

        $sellerType = $request->query('seller_type');
        if (! in_array($sellerType, $sellerTypes, true)) {
            $sellerType = $sellerTypes[0];
        }

        $profile = $sellerType === 'farmer'
            ? $user->farmerProfile
            : $user->resellerProfile;

        return view('dashboard.seller-product-create', [
            'user' => $user,
            'sellerTypes' => $sellerTypes,
            'sellerType' => $sellerType,
            'profile' => $profile,
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'unitCodes' => Product::UNIT_CODES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $sellerTypes = $this->sellerTypes($user);
        abort_if($sellerTypes === [], 403);

        $validated = $request->validate([
            'seller_type' => ['required', Rule::in($sellerTypes)],
            'seller_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s()-]{8,20}$/'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'unit_code' => ['required', Rule::in(Product::UNIT_CODES)],
            'price_idr' => ['required', 'integer', 'min:1'],
            ...$this->wholesalePricingRules(),
            'stock_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'minimum_purchase_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'lte:stock_quantity',
            ],
            'images' => ['required', 'array', 'min:1', 'max:6'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $storedImagePaths = [];
        $transactionCompleted = false;

        try {
            DB::transaction(function () use ($validated, $user, &$storedImagePaths): void {
                $profileAttributes = [
                    'phone' => $validated['phone'],
                    'province' => $validated['province'],
                    'city' => $validated['city'],
                    'district' => $validated['district'] ?? null,
                    'village' => $validated['village'] ?? null,
                    'address' => $validated['address'] ?? null,
                ];

                if ($validated['seller_type'] === 'farmer') {
                    $profile = FarmerProfile::updateOrCreate(
                        ['user_id' => $user->id],
                        ['farm_name' => $validated['seller_name']] + $profileAttributes,
                    );
                    $sellerIds = [
                        'farmer_profile_id' => $profile->id,
                        'reseller_profile_id' => null,
                    ];
                } else {
                    $profile = ResellerProfile::updateOrCreate(
                        ['user_id' => $user->id],
                        ['store_name' => $validated['seller_name']] + $profileAttributes,
                    );
                    $sellerIds = [
                        'farmer_profile_id' => null,
                        'reseller_profile_id' => $profile->id,
                    ];
                }

                $product = Product::create($sellerIds + [
                    'category_id' => $validated['category_id'],
                    'name' => $validated['name'],
                    'description' => $validated['description'],
                    'unit_code' => $validated['unit_code'],
                    'price_idr' => $validated['price_idr'],
                    'wholesale_price_idr' => $validated['wholesale_price_idr'] ?? null,
                    'stock_quantity' => $validated['stock_quantity'],
                    'minimum_purchase_quantity' => $validated['minimum_purchase_quantity'],
                    'wholesale_minimum_quantity' => $validated['wholesale_minimum_quantity'] ?? null,
                    'status' => 'draft',
                    'moderation_status' => 'pending_review',
                ]);

                foreach ($validated['images'] as $sortOrder => $image) {
                    $path = $image->store('products/'.$product->id, 'public');

                    if (! is_string($path)) {
                        throw new RuntimeException('Foto produk gagal disimpan. Silakan coba kembali.');
                    }

                    $storedImagePaths[] = $path;
                    $product->images()->create([
                        'path' => $path,
                        'alt_text' => $validated['name'],
                        'sort_order' => $sortOrder,
                    ]);
                }
            });

            $transactionCompleted = true;
        } finally {
            if (! $transactionCompleted && $storedImagePaths !== []) {
                Storage::disk('public')->delete($storedImagePaths);
            }
        }

        return redirect()
            ->route('seller.products.index', ['seller_type' => $validated['seller_type']])
            ->with('status', 'Produk berhasil dikirim dan menunggu persetujuan admin.');
    }

    public function edit(Request $request, Product $product): View
    {
        $context = $this->resolveOwnedProductContext($request->user(), $product);
        $product->load(['category', 'images', 'farmerProfile', 'resellerProfile']);

        return view('dashboard.seller-product-edit', [
            'user' => $request->user(),
            'product' => $product,
            'sellerType' => $context['sellerType'],
            'profile' => $context['profile'],
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'unitCodes' => Product::UNIT_CODES,
            'unitLabels' => self::UNIT_LABELS,
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $this->resolveOwnedProductContext($user, $product);

        if (in_array($product->status, ['suspended', 'archived'], true)) {
            throw ValidationException::withMessages([
                'product' => 'Produk yang ditangguhkan atau diarsipkan tidak dapat diubah.',
            ]);
        }

        $validated = $request->validate([
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'unit_code' => ['required', Rule::in(Product::UNIT_CODES)],
            'price_idr' => ['required', 'integer', 'min:1'],
            ...$this->wholesalePricingRules(),
            'stock_quantity' => ['required', 'numeric', 'gte:0', 'decimal:0,3'],
            'minimum_purchase_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'primary_image_id' => [
                'nullable',
                'integer',
                Rule::exists('product_images', 'id')->where('product_id', $product->id),
            ],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => [
                'integer',
                Rule::exists('product_images', 'id')->where('product_id', $product->id),
            ],
            'replace_images' => ['nullable', 'array'],
            'replace_images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'new_images' => ['nullable', 'array', 'max:6'],
            'new_images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ((float) $validated['stock_quantity'] > 0
            && (float) $validated['minimum_purchase_quantity'] > (float) $validated['stock_quantity']
        ) {
            throw ValidationException::withMessages([
                'minimum_purchase_quantity' => 'Minimum pembelian tidak boleh melebihi stok tersedia.',
            ]);
        }

        $newlyStoredPaths = [];
        $pathsToDeleteAfterCommit = [];
        $transactionCompleted = false;
        $wasRejected = false;

        try {
            DB::transaction(function () use (
                $request,
                $validated,
                $user,
                $product,
                &$newlyStoredPaths,
                &$pathsToDeleteAfterCommit,
                &$wasRejected,
            ): void {
                $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
                $this->resolveOwnedProductContext($user, $lockedProduct);

                if (in_array($lockedProduct->status, ['suspended', 'archived'], true)) {
                    throw ValidationException::withMessages([
                        'product' => 'Produk yang ditangguhkan atau diarsipkan tidak dapat diubah.',
                    ]);
                }

                $existingImages = $lockedProduct->images()->lockForUpdate()->get();
                $removeImageIds = array_values(array_unique(array_map(
                    'intval',
                    $validated['remove_image_ids'] ?? [],
                )));
                $replaceFiles = $request->file('replace_images', []);
                if (! is_array($replaceFiles)) {
                    $replaceFiles = [];
                }

                foreach (array_keys($replaceFiles) as $imageId) {
                    if (! $existingImages->contains('id', (int) $imageId)) {
                        throw ValidationException::withMessages([
                            'images' => 'Foto yang dipilih untuk diganti tidak ditemukan pada produk ini.',
                        ]);
                    }
                }

                $newFiles = $request->file('new_images', []);
                if (! is_array($newFiles)) {
                    $newFiles = [];
                }
                $newFiles = array_values(array_filter(
                    $newFiles,
                    fn ($file): bool => $file instanceof UploadedFile,
                ));

                $remainingExisting = $existingImages
                    ->reject(fn (ProductImage $img): bool => in_array($img->id, $removeImageIds, true))
                    ->values();

                $totalPhotos = $remainingExisting->count() + count($newFiles);
                if ($totalPhotos < 1) {
                    throw ValidationException::withMessages([
                        'images' => 'Produk harus memiliki minimal 1 foto.',
                    ]);
                }

                if ($totalPhotos > 6) {
                    throw ValidationException::withMessages([
                        'images' => 'Jumlah total foto produk maksimal 6 foto.',
                    ]);
                }

                $wasRejected = $lockedProduct->moderation_status === 'rejected';
                $updateAttributes = [
                    'category_id' => $validated['category_id'],
                    'name' => $validated['name'],
                    'description' => $validated['description'],
                    'unit_code' => $validated['unit_code'],
                    'price_idr' => $validated['price_idr'],
                    'wholesale_price_idr' => $validated['wholesale_price_idr'] ?? null,
                    'stock_quantity' => $validated['stock_quantity'],
                    'minimum_purchase_quantity' => $validated['minimum_purchase_quantity'],
                    'wholesale_minimum_quantity' => $validated['wholesale_minimum_quantity'] ?? null,
                ];

                if ($wasRejected) {
                    $updateAttributes['status'] = 'draft';
                    $updateAttributes['moderation_status'] = 'pending_review';
                    $updateAttributes['published_at'] = null;
                    $updateAttributes['expires_at'] = null;
                }

                $lockedProduct->update($updateAttributes);

                foreach ($existingImages as $image) {
                    if (in_array($image->id, $removeImageIds, true)) {
                        $pathsToDeleteAfterCommit[] = $image->path;
                        $image->delete();
                    }
                }

                $primaryImageId = isset($validated['primary_image_id']) ? (int) $validated['primary_image_id'] : null;
                if ($primaryImageId !== null && $remainingExisting->contains('id', $primaryImageId)) {
                    $remainingExisting = $remainingExisting
                        ->sortByDesc(fn (ProductImage $img): int => $img->id === $primaryImageId ? 1 : 0)
                        ->values();
                }

                $sortOrder = 0;
                foreach ($remainingExisting as $image) {
                    $attributes = [
                        'alt_text' => $validated['name'],
                        'sort_order' => $sortOrder++,
                    ];

                    $replacement = $replaceFiles[$image->id] ?? $replaceFiles[(string) $image->id] ?? null;
                    if ($replacement instanceof UploadedFile) {
                        $path = $replacement->store('products/'.$lockedProduct->id, 'public');
                        if (! is_string($path)) {
                            throw new RuntimeException('Foto pengganti gagal disimpan. Silakan coba kembali.');
                        }

                        $newlyStoredPaths[] = $path;
                        $pathsToDeleteAfterCommit[] = $image->path;
                        $attributes['path'] = $path;
                    }

                    $image->update($attributes);
                }

                foreach ($newFiles as $newImage) {
                    $path = $newImage->store('products/'.$lockedProduct->id, 'public');
                    if (! is_string($path)) {
                        throw new RuntimeException('Foto produk baru gagal disimpan. Silakan coba kembali.');
                    }

                    $newlyStoredPaths[] = $path;
                    $lockedProduct->images()->create([
                        'path' => $path,
                        'alt_text' => $validated['name'],
                        'sort_order' => $sortOrder++,
                    ]);
                }
            });

            $transactionCompleted = true;
        } finally {
            if (! $transactionCompleted && $newlyStoredPaths !== []) {
                Storage::disk('public')->delete($newlyStoredPaths);
            }
        }

        if ($pathsToDeleteAfterCommit !== []) {
            Storage::disk('public')->delete($pathsToDeleteAfterCommit);
        }

        return redirect()
            ->route('seller.products.edit', $product)
            ->with(
                'status',
                $wasRejected
                    ? 'Perubahan produk berhasil disimpan dan diajukan ulang untuk ditinjau admin.'
                    : 'Perubahan produk berhasil disimpan.',
            );
    }

    public function republish(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $this->resolveOwnedProductContext($user, $product);

        $request->validate([
            'confirm_stock' => ['required', 'accepted'],
            'confirm_quality' => ['required', 'accepted'],
        ], [
            'confirm_stock.accepted' => 'Konfirmasi ketersediaan stok panen wajib dicentang.',
            'confirm_quality.accepted' => 'Konfirmasi kualitas komoditas wajib dicentang.',
        ]);

        DB::transaction(function () use ($user, $product): void {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $this->resolveOwnedProductContext($user, $lockedProduct);

            if ($lockedProduct->moderation_status !== 'approved' || $lockedProduct->status !== 'published') {
                throw ValidationException::withMessages([
                    'republish' => 'Hanya produk yang sudah disetujui dan kedaluwarsa yang dapat dipublikasikan ulang.',
                ]);
            }

            if ($lockedProduct->expires_at === null || $lockedProduct->expires_at->isFuture()) {
                throw ValidationException::withMessages([
                    'republish' => 'Masa tayang produk masih aktif dan belum kedaluwarsa.',
                ]);
            }

            if ((float) $lockedProduct->stock_quantity <= 0
                || (float) $lockedProduct->stock_quantity < (float) $lockedProduct->minimum_purchase_quantity
            ) {
                throw ValidationException::withMessages([
                    'republish' => 'Perbarui stok agar memenuhi minimum pembelian sebelum mempublikasikan ulang produk.',
                ]);
            }

            $now = now();
            $newExpiresAt = $now->copy()->addDays(7);

            $lockedProduct->listingHistory()
                ->whereNull('ended_at')
                ->update(['ended_at' => $lockedProduct->expires_at]);

            $lockedProduct->update([
                'published_at' => $now,
                'expires_at' => $newExpiresAt,
            ]);

            $lockedProduct->listingHistory()->create([
                'published_at' => $now,
                'expires_at' => $newExpiresAt,
            ]);
        });

        return redirect()
            ->route('seller.products.edit', $product)
            ->with('status', 'Produk berhasil dipublikasikan ulang untuk 7 hari ke depan.');
    }

    /**
     * @return array{sellerType: string, profile: FarmerProfile|ResellerProfile}
     */
    private function resolveOwnedProductContext(User $user, Product $product): array
    {
        $sellerTypes = $this->sellerTypes($user);
        abort_if($sellerTypes === [], 403);

        if ($product->farmer_profile_id !== null && in_array('farmer', $sellerTypes, true)) {
            $farmerProfile = $user->farmerProfile()->first();
            if ($farmerProfile !== null && $product->farmer_profile_id === $farmerProfile->id) {
                return [
                    'sellerType' => 'farmer',
                    'profile' => $farmerProfile,
                ];
            }
        }

        if ($product->reseller_profile_id !== null && in_array('reseller', $sellerTypes, true)) {
            $resellerProfile = $user->resellerProfile()->first();
            if ($resellerProfile !== null && $product->reseller_profile_id === $resellerProfile->id) {
                return [
                    'sellerType' => 'reseller',
                    'profile' => $resellerProfile,
                ];
            }
        }

        abort(403);
    }

    /**
     * @return list<string>
     */
    private function sellerTypes(User $user): array
    {
        return $user->approvedSellerTypes();
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function wholesalePricingRules(): array
    {
        return [
            'wholesale_price_idr' => [
                'nullable',
                'required_with:wholesale_minimum_quantity',
                'integer',
                'min:1',
                'lt:price_idr',
            ],
            'wholesale_minimum_quantity' => [
                'nullable',
                'required_with:wholesale_price_idr',
                'numeric',
                'decimal:0,3',
                'gt:minimum_purchase_quantity',
                'lte:stock_quantity',
            ],
        ];
    }
}
