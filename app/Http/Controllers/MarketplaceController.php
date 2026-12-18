<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ResellerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:150'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0'],
            'province' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc'],
        ]);

        $searchTerm = trim($filters['q'] ?? '');
        $categorySlug = $filters['category'] ?? null;
        $priceMin = $filters['price_min'] ?? null;
        $priceMax = $filters['price_max'] ?? null;
        $province = $filters['province'] ?? null;
        $sort = $filters['sort'] ?? 'latest';

        if ($priceMin !== null && $priceMax !== null && (int) $priceMin > (int) $priceMax) {
            throw ValidationException::withMessages([
                'price_max' => 'Harga maksimum harus sama dengan atau lebih tinggi dari harga minimum.',
            ]);
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $activeProductsQuery = Product::query()
            ->with(['category', 'farmerProfile', 'resellerProfile', 'images'])
            ->where('moderation_status', 'approved')
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('expires_at', '>', now())
            ->whereColumn('stock_quantity', '>=', 'minimum_purchase_quantity')
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true));

        $productsQuery = clone $activeProductsQuery;

        if ($searchTerm !== '') {
            $productsQuery->where(function (Builder $query) use ($searchTerm) {
                $term = '%'.$searchTerm.'%';

                $query->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('farmerProfile', function (Builder $farmerQuery) use ($term) {
                        $farmerQuery->where('farm_name', 'like', $term)
                            ->orWhere('city', 'like', $term)
                            ->orWhere('province', 'like', $term);
                    })
                    ->orWhereHas('resellerProfile', function (Builder $resellerQuery) use ($term) {
                        $resellerQuery->where('store_name', 'like', $term)
                            ->orWhere('city', 'like', $term)
                            ->orWhere('province', 'like', $term);
                    });
            });
        }

        if ($categorySlug !== null) {
            $productsQuery->whereHas(
                'category',
                fn (Builder $query) => $query->where('slug', $categorySlug)
            );
        }

        if ($priceMin !== null) {
            $productsQuery->where('price_idr', '>=', $priceMin);
        }

        if ($priceMax !== null) {
            $productsQuery->where('price_idr', '<=', $priceMax);
        }

        if ($province !== null) {
            $productsQuery->where(function (Builder $query) use ($province) {
                $query->whereHas(
                    'farmerProfile',
                    fn (Builder $farmerQuery) => $farmerQuery->where('province', $province)
                )->orWhereHas(
                    'resellerProfile',
                    fn (Builder $resellerQuery) => $resellerQuery->where('province', $province)
                );
            });
        }

        $latestProducts = (clone $productsQuery)
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        $minimumOrderProducts = (clone $productsQuery)
            ->where('minimum_purchase_quantity', '>', 1)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        match ($sort) {
            'price_asc' => $productsQuery->orderBy('price_idr'),
            'price_desc' => $productsQuery->orderByDesc('price_idr'),
            default => $productsQuery->orderByDesc('published_at'),
        };

        $products = $productsQuery
            ->paginate(12)
            ->withQueryString();

        $publishedListings = function (Builder $query) {
            $query->where('moderation_status', 'approved')
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('expires_at', '>', now())
                ->whereColumn('stock_quantity', '>=', 'minimum_purchase_quantity')
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('is_active', true));
        };
        $provinces = FarmerProfile::query()
            ->whereHas('products', $publishedListings)
            ->distinct()
            ->orderBy('province')
            ->pluck('province')
            ->merge(
                ResellerProfile::query()
                    ->whereHas('products', $publishedListings)
                    ->distinct()
                    ->orderBy('province')
                    ->pluck('province')
            )
            ->unique()
            ->sort()
            ->values();

        $user = $request->user();
        $canAddToCart = $user instanceof User && $user->hasBuyerAccess();
        $canSell = $user instanceof User && $user->approvedSellerTypes() !== [];

        return view('marketplace.home', [
            'categories' => $categories,
            'products' => $products,
            'latestProducts' => $latestProducts,
            'minimumOrderProducts' => $minimumOrderProducts,
            'provinces' => $provinces,
            'searchTerm' => $searchTerm,
            'selectedCategory' => $categories->firstWhere('slug', $categorySlug),
            'selectedCategorySlug' => $categorySlug,
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'selectedProvince' => $province,
            'sort' => $sort,
            'canAddToCart' => $canAddToCart,
            'canSell' => $canSell,
            'geminiConfigured' => filled(config('services.gemini.api_key')),
        ]);
    }
}
