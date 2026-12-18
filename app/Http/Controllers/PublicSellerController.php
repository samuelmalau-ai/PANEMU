<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ResellerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSellerController extends Controller
{
    public function show(Request $request, string $sellerType, int $sellerProfile): View
    {
        abort_unless(in_array($sellerType, ['farmer', 'reseller'], true), 404);

        $profile = $sellerType === 'farmer'
            ? FarmerProfile::query()
                ->where('review_status', 'approved')
                ->where('store_status', 'active')
                ->findOrFail($sellerProfile)
            : ResellerProfile::query()
                ->where('review_status', 'approved')
                ->where('store_status', 'active')
                ->findOrFail($sellerProfile);

        $productsQuery = Product::query()
            ->with(['category', 'farmerProfile', 'resellerProfile', 'images'])
            ->where($sellerType === 'farmer' ? 'farmer_profile_id' : 'reseller_profile_id', $profile->id)
            ->where('moderation_status', 'approved')
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('expires_at', '>', now())
            ->whereColumn('stock_quantity', '>=', 'minimum_purchase_quantity')
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->orderByDesc('published_at');

        $user = $request->user();
        $canAddToCart = $user instanceof User
            && $user->id !== $profile->user_id
            && $user->hasBuyerAccess();

        return view('marketplace.seller', [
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
            'sellerType' => $sellerType,
            'profile' => $profile,
            'products' => $productsQuery->paginate(12),
            'canAddToCart' => $canAddToCart,
        ]);
    }
}
