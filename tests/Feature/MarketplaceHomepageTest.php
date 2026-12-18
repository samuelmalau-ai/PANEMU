<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ResellerProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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
            ->assertSee('data-guest-auth-actions', false)
            ->assertSee('data-guest-auth-login', false)
            ->assertSee('data-guest-auth-register', false)
            ->assertSee('Keranjang belanja')
            ->assertSee('Notifikasi')
            ->assertSee(asset('images/panemu-logo.png'), false)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertDontSee('Tamu');

        $content = $response->getContent();
        $primaryHeaderPosition = strpos($content, '<header class="sticky');
        $guestActionsPosition = strpos($content, 'data-guest-auth-actions');

        $this->assertNotFalse($primaryHeaderPosition);
        $this->assertNotFalse($guestActionsPosition);
        $this->assertGreaterThan($primaryHeaderPosition, $guestActionsPosition);
        $this->assertMatchesRegularExpression(
            '/<header class="sticky[^>]*>.*data-guest-auth-actions.*data-marketplace-shortcut="ai"/s',
            $content
        );
    }

    public function test_guest_can_find_the_existing_ai_shopping_assistant_from_the_homepage(): void
    {
        $this->seed(CategorySeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Asisten rekomendasi AI')
            ->assertSee('Masuk untuk menggunakan asisten')
            ->assertSee(route('login'), false);
    }

    public function test_signed_in_buyer_can_open_the_existing_gemini_assistant_from_the_homepage(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        config(['services.gemini.api_key' => 'test-key']);

        $buyer = User::factory()->create();
        $buyer->roles()->attach(Role::where('slug', 'buyer')->value('id'));

        $this->actingAs($buyer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Asisten rekomendasi AI')
            ->assertSee('Buka asisten belanja')
            ->assertSee(route('dashboard'), false);
    }

    public function test_signed_in_reseller_can_open_the_existing_gemini_assistant_from_the_homepage(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);

        $reseller = User::factory()->create();
        $reseller->roles()->attach(Role::where('slug', 'reseller')->value('id'));
        ResellerProfile::create([
            'user_id' => $reseller->id,
            'store_name' => 'Toko Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
        ]);

        $this->actingAs($reseller)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Asisten rekomendasi AI')
            ->assertSee('Asisten AI')
            ->assertSee(route('dashboard'), false);
    }

    public function test_seller_without_a_buyer_role_is_not_offered_the_ai_assistant(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);

        $seller = User::factory()->create();
        $seller->roles()->attach(Role::where('slug', 'farmer')->value('id'));
        FarmerProfile::create([
            'user_id' => $seller->id,
            'farm_name' => 'Kebun Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
        ]);

        $this->actingAs($seller)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Asisten rekomendasi AI')
            ->assertSee('Asisten rekomendasi tersedia untuk akun pembeli dan reseller.')
            ->assertDontSee('Buka asisten belanja')
            ->assertDontSee('Masuk untuk menggunakan asisten');
    }

    public function test_login_page_only_shows_registration_below_the_form(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('Belum memiliki akun?')
            ->assertSee('Daftar sekarang');

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'href="'.route('register').'"')
        );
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
            ->assertDontSee('data-guest-auth-actions', false)
            ->assertDontSee('data-guest-auth-login', false)
            ->assertDontSee('data-guest-auth-register', false)
            ->assertDontSee('Tamu');
    }

    public function test_buyer_sees_four_shortcuts_and_tools_links_directly_to_the_buyer_dashboard(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);

        $buyer = User::factory()->create(['name' => 'Nadia Buyer']);
        $buyer->roles()->attach(Role::where('slug', 'buyer')->value('id'));

        $response = $this->actingAs($buyer)->get(route('home'));
        $response->assertOk()
            ->assertSee('Peran akun:')
            ->assertSee('Pembeli')
            ->assertSee('data-marketplace-shortcut="tools"', false)
            ->assertSee(route('dashboard'), false)
            ->assertDontSee('data-tools-menu', false)
            ->assertDontSee('Aktivitas Pembelian')
            ->assertDontSee('Kelola Peran Akun')
            ->assertDontSee('Pesanan Saya')
            ->assertDontSee('Wishlist')
            ->assertDontSee('Pendapatan')
            ->assertDontSee('admin.seller-applications', false);

        $this->assertSame(4, substr_count($response->getContent(), 'data-marketplace-shortcut="'));
    }

    public function test_farmer_tools_open_the_shared_user_dashboard_without_buyer_access(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);

        $farmer = User::factory()->create();
        $farmer->roles()->attach(Role::where('slug', 'farmer')->value('id'));
        FarmerProfile::create([
            'user_id' => $farmer->id,
            'farm_name' => 'Kebun Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
        ]);

        $response = $this->actingAs($farmer)->get(route('home'));
        $response->assertOk()
            ->assertSee('data-marketplace-shortcut="tools"', false)
            ->assertSee(route('dashboard'), false)
            ->assertSee('Buka dashboard pengguna')
            ->assertSee('Tambahkan role Pembeli untuk memakai Asisten AI')
            ->assertSee('Tambahkan role Pembeli untuk menggunakan keranjang')
            ->assertDontSee('data-tools-menu', false)
            ->assertDontSee('Aktivitas Penjualan')
            ->assertDontSee('Produk Saya')
            ->assertDontSee('admin.seller-applications', false);

        $this->assertSame(4, substr_count($response->getContent(), 'data-marketplace-shortcut="'));
    }

    public function test_reseller_tools_open_the_shared_user_dashboard_and_ai_remains_available(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);

        $reseller = User::factory()->create();
        $reseller->roles()->attach(Role::where('slug', 'reseller')->value('id'));
        ResellerProfile::create([
            'user_id' => $reseller->id,
            'store_name' => 'Toko Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
        ]);

        $response = $this->actingAs($reseller)->get(route('home'));
        $response->assertOk()
            ->assertSee(route('dashboard'), false)
            ->assertSee('Buka dashboard pengguna')
            ->assertSee('Asisten AI')
            ->assertDontSee('data-tools-menu', false)
            ->assertDontSee('admin.seller-applications', false);

        $this->assertSame(4, substr_count($response->getContent(), 'data-marketplace-shortcut="'));
    }

    public function test_registration_page_explains_seller_applications_are_reviewed_separately(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('Buat Akun PANEMU Anda')
            ->assertSee('Akun pembeli')
            ->assertSee('Peran penjual baru aktif setelah admin meninjau pengajuan Anda.')
            ->assertDontSee('name="roles[]" value="farmer"', false)
            ->assertDontSee('name="roles[]" value="reseller"', false)
            ->assertSee('No. WhatsApp')
            ->assertSee('Email OTP')
            ->assertSee('WhatsApp OTP')
            ->assertSee('password_confirmation');
    }

    public function test_registration_always_creates_buyer_role_even_if_a_seller_role_is_forged(): void
    {
        $this->seed(RoleSeeder::class);
        Mail::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Nadia Test',
            'email' => 'nadia@example.test',
            'phone' => '+6281234567890',
            'roles' => ['buyer', 'farmer'],
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $user = User::where('email', 'nadia@example.test')->firstOrFail();

        $response->assertRedirect(route('otp.challenge'));
        $this->assertGuest();
        $this->assertNull($user->account_verified_at);
        Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail) => $mail->hasTo('nadia@example.test'));

        $code = Mail::sent(OtpCodeMail::class)->first()->code;
        $this->post(route('otp.verify'), ['code' => $code])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($user->fresh()->account_verified_at);
        $this->assertSame('+6281234567890', $user->fresh()->phone);
        $this->assertSame(
            ['buyer'],
            $user->roles()->orderBy('slug')->pluck('slug')->all()
        );
    }

    public function test_registration_rejects_an_invalid_whatsapp_phone_number(): void
    {
        $this->seed(RoleSeeder::class);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Nadia Test',
                'email' => 'nadia-invalid-phone@example.test',
                'phone' => 'bukan-nomor',
                'roles' => ['buyer'],
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', ['email' => 'nadia-invalid-phone@example.test']);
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
            'moderation_status' => 'approved',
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
            'status' => 'draft',
            'moderation_status' => 'pending_review',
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
            'moderation_status' => 'approved',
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
            'moderation_status' => 'approved',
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
            'moderation_status' => 'approved',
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
            'moderation_status' => 'approved',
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
