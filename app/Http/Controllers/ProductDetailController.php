<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProductDetailController extends Controller
{
    public function show(Request $request, Product $product): View|Response
    {
        $product->load(['category', 'images', 'farmerProfile', 'resellerProfile']);

        abort_unless(
            $product->moderation_status === 'approved'
                && $product->status === 'published'
                && $product->published_at !== null
                && $product->published_at->lte(now())
                && $product->category?->is_active === true,
            404,
        );

        $layoutData = $this->marketplaceLayoutData();
        if ($product->expires_at === null || $product->expires_at->lte(now())) {
            return response()->view('marketplace.products.unavailable', [
                ...$layoutData,
                'product' => $product,
            ], 410);
        }

        $sellerProfile = $product->farmerProfile ?? $product->resellerProfile;
        $sellerType = $product->farmerProfile !== null ? 'farmer' : 'reseller';
        $sellerUserId = $sellerProfile?->user_id;
        $user = $request->user();
        $canPurchase = $user instanceof User
            && $user->hasBuyerAccess()
            && $sellerUserId !== $user->id;
        $stockAvailable = (float) $product->stock_quantity >= (float) $product->minimum_purchase_quantity;
        $canAddToCart = $canPurchase && $stockAvailable;
        $canViewSellerProfile = $sellerProfile !== null
            && $sellerProfile->review_status === 'approved'
            && $sellerProfile->store_status === 'active';

        $relatedProducts = Product::query()
            ->with(['category', 'farmerProfile', 'resellerProfile', 'images'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('moderation_status', 'approved')
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('expires_at', '>', now())
            ->whereColumn('stock_quantity', '>=', 'minimum_purchase_quantity')
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return view('marketplace.products.show', [
            ...$layoutData,
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'sellerType' => $sellerType,
            'sellerProfile' => $sellerProfile,
            'sellerUserId' => $sellerUserId,
            'canPurchase' => $canPurchase,
            'canAddToCart' => $canAddToCart,
            'stockAvailable' => $stockAvailable,
            'canViewSellerProfile' => $canViewSellerProfile,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function marketplaceLayoutData(): array
    {
        return [
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'searchTerm' => '',
            'selectedCategorySlug' => null,
            'priceMin' => null,
            'priceMax' => null,
            'selectedProvince' => null,
            'sort' => 'latest',
        ];
    }
}
