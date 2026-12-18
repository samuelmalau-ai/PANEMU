<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\Role;
use App\Models\ResellerProfile;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BuyerDashboardAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_dashboard_ranks_same_city_candidates_and_sends_only_public_catalog_data_to_gemini(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        config([
            'services.gemini.api_key' => 'test-key',
            'services.gemini.model' => 'gemini-3.8-flash',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Saya menemukan pilihan tomat dari wilayah sekitar.']],
                    ],
                ]],
            ]),
        ]);

        $buyer = User::factory()->create([
            'preferred_city' => 'Bandung',
            'preferred_province' => 'Jawa Barat',
        ]);
        $buyer->roles()->attach(Role::where('slug', 'buyer')->value('id'));

        $sameCity = $this->createTomatoProduct('Kebun Bandung', 'Bandung', 'Jawa Barat');
        $sameProvince = $this->createTomatoProduct('Kebun Garut', 'Garut', 'Jawa Barat');

        $this->actingAs($buyer)
            ->post(route('dashboard.assistant'), ['prompt' => 'Saya ingin membeli tomat, cari penjual terdekat'])
            ->assertRedirect();

        $chat = session('panemu.assistant_chat');
        $this->assertSame($sameCity->name, $chat[1]['products'][0]['name']);
        $this->assertSame($sameProvince->name, $chat[1]['products'][1]['name']);

        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-key'));
        Http::assertSent(function ($request) {
            $payload = json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            return ! str_contains($payload, 'preferred_city')
                && str_contains($payload, 'Kota yang sama');
        });
    }

    public function test_buyer_dashboard_requires_a_location_before_recommending_products(): void
    {
        $this->seed(RoleSeeder::class);
        $buyer = User::factory()->create();
        $buyer->roles()->attach(Role::where('slug', 'buyer')->value('id'));

        $this->actingAs($buyer)
            ->post(route('dashboard.assistant'), ['prompt' => 'Tomat'])
            ->assertSessionHasErrors('prompt');

        Http::assertNothingSent();
    }

    public function test_buyer_dashboard_greets_the_user_and_suggests_registered_seller_locations(): void
    {
        $this->seed(RoleSeeder::class);
        $buyer = User::factory()->create([
            'name' => 'Nadia Test',
            'email' => 'nadia@example.test',
        ]);
        $buyer->roles()->attach(Role::where('slug', 'buyer')->value('id'));

        FarmerProfile::create([
            'user_id' => User::factory()->create()->id,
            'farm_name' => 'Kebun Bandung',
            'phone' => '08123456789',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
        ]);
        ResellerProfile::create([
            'user_id' => User::factory()->create()->id,
            'store_name' => 'Toko Surabaya',
            'phone' => '08123456780',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
        ]);

        $this->actingAs($buyer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Halo, Nadia Test')
            ->assertDontSee('nadia@example.test')
            ->assertSee('preferred-provinces')
            ->assertSee('preferred-cities')
            ->assertSee('value="Jawa Barat"', false)
            ->assertSee('value="Jawa Timur"', false)
            ->assertSee('"Bandung"', false)
            ->assertSee('"Surabaya"', false)
            ->assertDontSee('Marketplace');
    }

    public function test_farmer_can_access_the_shared_user_dashboard_without_buyer_tools(): void
    {
        $this->seed(RoleSeeder::class);
        $farmer = User::factory()->create();
        $farmer->roles()->attach(Role::where('slug', 'farmer')->value('id'));

        $this->actingAs($farmer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Pengguna')
            ->assertSee('Terkunci')
            ->assertDontSee('Asisten Belanja');
    }

    private function createTomatoProduct(string $farmName, string $city, string $province): Product
    {
        $farmer = FarmerProfile::create([
            'user_id' => User::factory()->create()->id,
            'farm_name' => $farmName,
            'phone' => '08123456789',
            'province' => $province,
            'city' => $city,
        ]);

        return Product::create([
            'farmer_profile_id' => $farmer->id,
            'category_id' => Category::where('slug', 'sayuran')->value('id'),
            'name' => 'Tomat Segar '.$farmName,
            'description' => 'Tomat merah dari kebun.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now(),
            'expires_at' => now()->addDays(3),
        ]);
    }
}
