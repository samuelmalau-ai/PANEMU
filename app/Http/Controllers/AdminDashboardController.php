<?php

namespace App\Http\Controllers;

use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ResellerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->roles()->where('slug', 'admin')->exists(), 403);

        $approvedFarmerUserIds = DB::table('farmer_profiles as farmer')
            ->join('user_roles', 'user_roles.user_id', '=', 'farmer.user_id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('farmer.review_status', 'approved')
            ->where('roles.slug', 'farmer')
            ->select('farmer.user_id');

        $approvedResellerUserIds = DB::table('reseller_profiles as reseller')
            ->join('user_roles', 'user_roles.user_id', '=', 'reseller.user_id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('reseller.review_status', 'approved')
            ->where('roles.slug', 'reseller')
            ->select('reseller.user_id');

        $approvedSellerCount = DB::query()
            ->fromSub($approvedFarmerUserIds->union($approvedResellerUserIds), 'approved_sellers')
            ->count();

        return view('admin.dashboard', [
            'totalUsers' => User::query()->count(),
            'buyerAccounts' => DB::table('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('roles.slug', 'buyer')
                ->distinct()
                ->count('user_roles.user_id'),
            'approvedSellerCount' => $approvedSellerCount,
            'activeProductCount' => Product::query()
                ->where('moderation_status', 'approved')
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('expires_at', '>', now())
                ->whereColumn('stock_quantity', '>=', 'minimum_purchase_quantity')
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->count(),
            'pendingFarmerApplications' => FarmerProfile::query()
                ->where('review_status', 'pending')
                ->count(),
            'pendingResellerApplications' => ResellerProfile::query()
                ->where('review_status', 'pending')
                ->count(),
            'pendingProductReviews' => Product::query()
                ->where('moderation_status', 'pending_review')
                ->count(),
        ]);
    }
}
