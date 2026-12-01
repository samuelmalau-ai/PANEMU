<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceHomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_real_categories_and_an_empty_state_without_fake_products(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Sayuran')
            ->assertSee('Beras dan biji-bijian')
            ->assertSee('Kategori komoditas pertanian')
            ->assertSee('Belum ada produk aktif')
            ->assertDontSee('18.500')
            ->assertDontSee('Rp 39.500');
    }

    public function test_guest_sees_login_and_registration_actions(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Masuk')
            ->assertSee('Daftar')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertDontSee('Tamu');
    }

    public function test_authenticated_user_sees_signed_in_status_and_logout_action(): void
    {
        $this->seed(CategorySeeder::class);
        $user = User::factory()->create(['name' => 'Nadia Test']);

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk()
            ->assertSee('Sudah masuk')
            ->assertSee('Status akun: sudah masuk')
            ->assertSee('Nadia Test')
            ->assertSee(route('logout'), false)
            ->assertDontSee('Tamu');
    }

    public function test_registration_page_renders_with_role_options(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('Buat akun PANEMU')
            ->assertSee('Petani')
            ->assertSee('Pembeli')
            ->assertSee('Reseller')
            ->assertSee('password_confirmation');
    }

    public function test_registration_creates_user_with_selected_roles_and_returns_to_marketplace(): void
    {
        $this->seed(RoleSeeder::class);

        $response = $this->post(route('register.store'), [
            'name' => 'Nadia Test',
            'email' => 'nadia@example.test',
            'roles' => ['buyer', 'farmer'],
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $user = User::where('email', 'nadia@example.test')->firstOrFail();

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(
            ['buyer', 'farmer'],
            $user->roles()->orderBy('slug')->pluck('slug')->all()
        );
    }

    public function test_search_only_shows_published_unexpired_products_that_meet_minimum_stock(): void
    {
        $this->seed(CategorySeeder::class);

        $category = Category::where('slug', 'sayuran')->firstOrFail();
        $farmer = FarmerProfile::create([
            'user_id' => User::factory()->create()->id,
            'farm_name' => 'Kebun Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
        ]);

        Product::create([
            'farmer_profile_id' => $farmer->id,
            'category_id' => $category->id,
            'name' => 'Tomat Segar',
            'description' => 'Tomat merah dari kebun.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 25,
            'minimum_purchase_quantity' => 2,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'expires_at' => now()->addDays(6),
        ]);

        Product::create([
            'farmer_profile_id' => $farmer->id,
            'category_id' => $category->id,
            'name' => 'Tomat Menunggu Review',
            'description' => 'Belum disetujui.',
            'unit_code' => 'kg',
            'price_idr' => 10000,
            'stock_quantity' => 10,
            'minimum_purchase_quantity' => 1,
            'status' => 'pending_review',
            'published_at' => null,
            'expires_at' => null,
        ]);

        Product::create([
            'farmer_profile_id' => $farmer->id,
            'category_id' => $category->id,
            'name' => 'Tomat Premium',
            'description' => 'Harga di atas batas filter.',
            'unit_code' => 'kg',
            'price_idr' => 18000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'published_at' => now()->subMinutes(30),
            'expires_at' => now()->addDays(6),
        ]);

        $otherFarmer = FarmerProfile::create([
            'user_id' => User::factory()->create()->id,
            'farm_name' => 'Kebun Uji Jawa Tengah',
            'phone' => '081234567891',
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
        ]);

        Product::create([
            'farmer_profile_id' => $otherFarmer->id,
            'category_id' => $category->id,
            'name' => 'Tomat Jawa Tengah',
            'description' => 'Produk dari provinsi lain.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'published_at' => now()->subMinutes(20),
            'expires_at' => now()->addDays(6),
        ]);

        Product::create([
            'farmer_profile_id' => $farmer->id,
            'category_id' => $category->id,
            'name' => 'Tomat Kedaluwarsa',
            'description' => 'Masa tayang sudah berakhir.',
            'unit_code' => 'kg',
            'price_idr' => 9000,
            'stock_quantity' => 10,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'published_at' => now()->subDays(8),
            'expires_at' => now()->subDay(),
        ]);

        Product::create([
            'farmer_profile_id' => $farmer->id,
            'category_id' => $category->id,
            'name' => 'Tomat Stok Kurang',
            'description' => 'Stok di bawah minimum pembelian.',
            'unit_code' => 'kg',
            'price_idr' => 8000,
            'stock_quantity' => 1,
            'minimum_purchase_quantity' => 2,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'expires_at' => now()->addDays(6),
        ]);

        $response = $this->get(route('home', [
            'q' => 'Tomat',
            'category' => 'sayuran',
            'price_min' => 10000,
            'price_max' => 15000,
            'province' => 'Jawa Barat',
        ]));

        $response->assertOk()
            ->assertSee('Penawaran terbaru')
            ->assertSee('Tomat Segar')
            ->assertSee('Rp 12.000')
            ->assertSee('Min. pembelian:')
            ->assertSee('2 kg')
            ->assertSee('Kebun Uji')
            ->assertDontSee('Tomat Premium')
            ->assertDontSee('Tomat Jawa Tengah')
            ->assertDontSee('Tomat Menunggu Review')
            ->assertDontSee('Tomat Kedaluwarsa')
            ->assertDontSee('Tomat Stok Kurang');
    }

    public function test_price_filter_rejects_a_maximum_below_the_minimum(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->from(route('home'))->get(route('home', [
            'price_min' => 20000,
            'price_max' => 10000,
        ]));

        $response->assertRedirect(route('home'))
            ->assertSessionHasErrors('price_max');
    }
}
