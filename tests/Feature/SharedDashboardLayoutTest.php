<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedDashboardLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_pages_share_the_dashboard_shell_and_only_link_to_available_features(): void
    {
        $this->seed(RoleSeeder::class);
        $buyer = $this->userWithRoles('buyer');

        $response = $this->actingAs($buyer)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('id="panel-sidebar"', false)
            ->assertSee('data-icon="auto_awesome"', false)
            ->assertSee('data-icon="search"', false)
            ->assertSee('data-icon="shopping_cart"', false)
            ->assertSee('data-marketplace-shortcut="ai"', false)
            ->assertSee('data-marketplace-shortcut="notifications"', false)
            ->assertSee('data-marketplace-shortcut="cart"', false)
            ->assertSee('data-marketplace-shortcut="tools"', false)
            ->assertSee('data-tools-icon="true"', false)
            ->assertSee('data-panel-nav="home"', false)
            ->assertSee('data-panel-nav="assistant"', false)
            ->assertSee('data-panel-nav="profile"', false)
            ->assertSee('Peran akun:')
            ->assertSee('Sudah masuk')
            ->assertSee('Dashboard Pengguna')
            ->assertSee('Asisten Belanja')
            ->assertSee('Aktivitas Penjualan')
            ->assertSee('Produk Saya')
            ->assertSee('Tambah Produk')
            ->assertSee('Permintaan Pembelian')
            ->assertSee('Profil Toko')
            ->assertSee('Terkunci')
            ->assertSee('Lihat atau ajukan role Seller')
            ->assertSee('Profil & Pengaturan Akun')
            ->assertSee('Notifikasi')
            ->assertSee('Keluar')
            ->assertDontSee('material-symbols-outlined', false)
            ->assertSee('return confirm(', false)
            ->assertSee('href="'.route('profile.show').'"', false)
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('Beranda')
            ->assertDontSee('Peran aktif')
            ->assertDontSee('Pesanan Saya')
            ->assertDontSee('Wishlist')
            ->assertDontSee('Pendapatan &amp; Pencairan')
            ->assertDontSee('admin.seller-applications', false);

        $this->assertSame(4, substr_count($response->getContent(), 'data-marketplace-shortcut="'));
        $this->assertSame(1, substr_count($response->getContent(), 'data-panel-nav="profile"'));
        $this->assertStringNotContainsString('data-panel-nav="settings"', $response->getContent());
        $this->assertStringNotContainsString('data-panel-nav="roles"', $response->getContent());

        foreach ([
            route('cart.index'),
            route('notifications.index'),
            route('conversations.index'),
            route('profile.show'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('id="panel-sidebar"', false)
                ->assertSee('data-marketplace-shortcut="tools"', false)
                ->assertSee('id="panel-open-btn"', false)
                ->assertDontSee('material-symbols-outlined', false);
        }

        $profileResponse = $this->get(route('profile.show'));
        $profileResponse->assertOk()
            ->assertSee('id="account-settings"', false)
            ->assertSee('id="account-roles-heading"', false)
            ->assertSee('Role akun')
            ->assertSee('Informasi akun');
        $this->assertMatchesRegularExpression(
            '/<a(?=[^>]*data-panel-nav="profile")(?=[^>]*aria-current="page")[^>]*>/',
            $profileResponse->getContent()
        );

        $applicationResponse = $this->get(route('seller.application.create'));
        $applicationResponse->assertOk();
        $this->assertStringNotContainsString('data-panel-nav="settings"', $applicationResponse->getContent());
        $this->assertStringNotContainsString('data-panel-nav="roles"', $applicationResponse->getContent());
    }

    public function test_multi_role_seller_sees_the_union_of_permitted_links_with_one_shared_sidebar(): void
    {
        $this->seed(RoleSeeder::class);
        $user = $this->userWithRoles('buyer', 'farmer');
        $profile = FarmerProfile::create([
            'user_id' => $user->id,
            'farm_name' => 'Kebun Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
        ]);

        $response = $this->actingAs($user)->get(route('seller.products.index'));
        $response->assertOk()
            ->assertSee('data-panel-nav="summary"', false)
            ->assertSee('data-panel-nav="products"', false)
            ->assertSee('href="'.route('seller.products.index').'"', false)
            ->assertSee('href="'.route('seller.products.create').'"', false)
            ->assertSee('data-panel-nav="assistant"', false)
            ->assertSee('data-panel-nav="chat"', false)
            ->assertSee('data-panel-nav="profile"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Peran akun:')
            ->assertDontSee('material-symbols-outlined', false)
            ->assertDontSee('Pesanan Saya')
            ->assertDontSee('Wishlist')
            ->assertDontSee('admin.seller-applications', false);

        $this->assertSame(1, substr_count($response->getContent(), 'data-panel-nav="products"'));

        $category = Category::create([
            'name' => 'Sayuran',
            'slug' => 'sayuran',
            'is_active' => true,
        ]);
        $product = Product::create([
            'farmer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'name' => 'Tomat Kebun',
            'description' => 'Tomat segar.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now()->subDay(),
            'expires_at' => now()->addDays(6),
        ]);

        $editResponse = $this->actingAs($user)->get(route('seller.products.edit', $product));
        $editResponse->assertOk()
            ->assertSee('id="panel-sidebar"', false)
            ->assertSee('data-panel-nav="products"', false)
            ->assertSee('Produk Saya')
            ->assertSee('Edit Produk')
            ->assertDontSee('material-symbols-outlined', false);
        $this->assertMatchesRegularExpression(
            '/<a(?=[^>]*data-panel-nav="products")(?=[^>]*aria-current="page")[^>]*>/',
            $editResponse->getContent()
        );

        $createResponse = $this->actingAs($user)->get(route('seller.products.create'));
        $createResponse->assertOk()
            ->assertSee('data-panel-nav="create-product"', false)
            ->assertSee('Tambah Produk')
            ->assertSee('name="images[]"', false)
            ->assertDontSee('Tomat Kebun');
        $this->assertMatchesRegularExpression(
            '/<a(?=[^>]*data-panel-nav="create-product")(?=[^>]*aria-current="page")[^>]*>/',
            $createResponse->getContent()
        );
    }

    public function test_seller_application_uses_local_svg_icons_instead_of_font_ligatures(): void
    {
        $this->seed(RoleSeeder::class);
        $seller = $this->userWithRoles('farmer');

        $this->actingAs($seller)
            ->get(route('seller.application.create'))
            ->assertOk()
            ->assertSee('data-icon="inventory_2"', false)
            ->assertSee('data-icon="dashboard"', false)
            ->assertSee('data-icon="info"', false)
            ->assertDontSee('material-symbols-outlined', false);
    }

    public function test_administrator_page_uses_its_own_navigation_without_marketplace_shortcuts(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->userWithRoles('admin');

        $this->actingAs($admin)
            ->get(route('admin.seller-applications.index'))
            ->assertOk()
            ->assertSee('id="admin-panel-sidebar"', false)
            ->assertSee('data-icon="fact_check"', false)
            ->assertDontSee('material-symbols-outlined', false)
            ->assertSee('aria-label="Menu administrasi"', false)
            ->assertSee('Pengajuan Penjual')
            ->assertSee('Keluar')
            ->assertSee('return confirm(', false)
            ->assertDontSee('data-marketplace-shortcut=', false)
            ->assertDontSee('Aktivitas Penjualan')
            ->assertDontSee('Asisten Belanja')
            ->assertDontSee('Profil Saya');
    }

    public function test_admin_dashboard_is_the_admin_landing_page_and_is_not_available_to_buyers(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->userWithRoles('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard administrasi')
            ->assertSee('Total pengguna')
            ->assertSee('Seller disetujui')
            ->assertSee('Produk aktif')
            ->assertSee('Produk menunggu moderasi')
            ->assertSee('Pemantauan order dan payment belum tersedia')
            ->assertSee('Aktivitas Admin')
            ->assertSee(route('admin.seller-applications.index'), false)
            ->assertSee(route('admin.products.index'), false)
            ->assertDontSee('data-admin-module="users"', false)
            ->assertDontSee('data-admin-module="orders"', false)
            ->assertDontSee('data-admin-module="transactions"', false)
            ->assertDontSee('data-admin-module="reports"', false)
            ->assertDontSee('data-admin-module="settings"', false)
            ->assertSee('id="admin-panel-sidebar"', false)
            ->assertSee('data-icon="dashboard"', false)
            ->assertDontSee('data-marketplace-shortcut=', false);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        $buyer = $this->userWithRoles('buyer');
        $this->actingAs($buyer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_metrics_use_database_records_and_pending_sellers_cannot_open_seller_routes(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->userWithRoles('admin');
        $this->userWithRoles('buyer');
        $approvedSeller = $this->userWithRoles('farmer');
        $approvedProfile = FarmerProfile::create([
            'user_id' => $approvedSeller->id,
            'farm_name' => 'Kebun Disetujui',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
        ]);
        $pendingApplicant = $this->userWithRoles('farmer');
        FarmerProfile::create([
            'user_id' => $pendingApplicant->id,
            'farm_name' => 'Kebun Menunggu',
            'phone' => '081234567891',
            'province' => 'Jawa Barat',
            'city' => 'Garut',
            'review_status' => 'pending',
        ]);
        $category = Category::create([
            'name' => 'Sayuran',
            'slug' => 'sayuran',
            'is_active' => true,
        ]);
        Product::create([
            'farmer_profile_id' => $approvedProfile->id,
            'category_id' => $category->id,
            'name' => 'Tomat Aktif',
            'description' => 'Listing aktif untuk pengujian.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now()->subDay(),
            'expires_at' => now()->addDays(6),
        ]);
        Product::create([
            'farmer_profile_id' => $approvedProfile->id,
            'category_id' => $category->id,
            'name' => 'Cabai Menunggu',
            'description' => 'Listing menunggu moderasi.',
            'unit_code' => 'kg',
            'price_idr' => 15000,
            'stock_quantity' => 10,
            'minimum_purchase_quantity' => 1,
            'status' => 'draft',
            'moderation_status' => 'pending_review',
        ]);

        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboard->assertOk()
            ->assertSee('data-admin-metric="total-users"', false)
            ->assertSee('data-admin-metric="buyer-accounts"', false)
            ->assertSee('data-admin-metric="approved-sellers"', false)
            ->assertSee('data-admin-metric="active-products"', false)
            ->assertSee('data-admin-metric="pending-seller-applications"', false)
            ->assertSee('data-admin-metric="pending-product-reviews"', false)
            ->assertSee('Belum tersedia')
            ->assertDontSee('Rp 0')
            ->assertDontSee('GMV Rp');

        foreach ([
            'total-users' => 4,
            'buyer-accounts' => 1,
            'approved-sellers' => 1,
            'active-products' => 1,
            'pending-seller-applications' => 1,
            'pending-product-reviews' => 1,
        ] as $metric => $expectedValue) {
            $this->assertMatchesRegularExpression(
                '/data-admin-metric="'.$metric.'".*?<p class="mt-2 font-display text-3xl text-panemu-ink">'
                    .$expectedValue.'<\/p>/s',
                $dashboard->getContent(),
                'Dashboard metric '.$metric.' must match the database value.',
            );
        }

        $this->actingAs($pendingApplicant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Pengguna')
            ->assertSee('Pengajuan Seller sedang ditinjau.')
            ->assertSee('Terkunci');

        $this->actingAs($pendingApplicant)
            ->get(route('seller.products.index'))
            ->assertForbidden();

        $this->actingAs($pendingApplicant)
            ->get(route('seller.management.index'))
            ->assertForbidden();

        $this->actingAs($pendingApplicant)
            ->get(route('seller.store-profile.edit'))
            ->assertForbidden();
    }

    private function userWithRoles(string ...$slugs): User
    {
        $user = User::factory()->create();
        $roleIds = Role::query()->whereIn('slug', $slugs)->pluck('id');
        $user->roles()->attach($roleIds);

        return $user;
    }
}
