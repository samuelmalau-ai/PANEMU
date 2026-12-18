<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\Role;
use App\Models\ResellerProfile;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_add_update_and_remove_a_product_from_the_cart(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        $product = $this->createProduct();

        $this->actingAs($buyer)
            ->post(route('cart.items.store', $product), ['quantity' => '2'])
            ->assertRedirect(route('cart.index'));

        $item = CartItem::query()->firstOrFail();
        $this->assertSame('2.000', $item->quantity);

        $this->actingAs($buyer)
            ->put(route('cart.items.update', $item), ['quantity' => '4'])
            ->assertRedirect(route('cart.index'));

        $this->assertSame('4.000', $item->fresh()->quantity);
        $this->actingAs($buyer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp 60.000');

        $this->actingAs($buyer)
            ->delete(route('cart.items.destroy', $item))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_cart_uses_wholesale_price_only_at_the_configured_quantity(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        $product = $this->createProduct([
            'wholesale_price_idr' => 12000,
            'wholesale_minimum_quantity' => 10,
        ]);

        $this->actingAs($buyer)
            ->post(route('cart.items.store', $product), ['quantity' => '9'])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($buyer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 135.000');

        $item = CartItem::query()->firstOrFail();
        $this->actingAs($buyer)
            ->put(route('cart.items.update', $item), ['quantity' => '10'])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($buyer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp 12.000')
            ->assertSee('Rp 120.000');
    }

    public function test_cart_rejects_quantities_below_the_minimum_or_above_stock(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        $product = $this->createProduct([
            'minimum_purchase_quantity' => 2,
            'stock_quantity' => 5,
        ]);

        $this->actingAs($buyer)
            ->from(route('home'))
            ->post(route('cart.items.store', $product), ['quantity' => '1'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        $this->actingAs($buyer)
            ->from(route('home'))
            ->post(route('cart.items.store', $product), ['quantity' => '6'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_only_buyers_and_resellers_can_access_the_cart(): void
    {
        $this->seedMarketplace();
        $farmer = User::factory()->create();
        $farmer->roles()->attach(Role::query()->where('slug', 'farmer')->firstOrFail());
        $product = $this->createProduct();

        $this->post(route('cart.items.store', $product))->assertRedirect(route('login'));
        $this->actingAs($farmer)->get(route('cart.index'))->assertForbidden();
    }

    public function test_reseller_cart_access_requires_an_approved_profile(): void
    {
        $this->seedMarketplace();
        $reseller = User::factory()->create();
        $reseller->roles()->attach(Role::query()->where('slug', 'reseller')->firstOrFail());
        $profile = ResellerProfile::create([
            'user_id' => $reseller->id,
            'store_name' => 'Toko Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'pending',
        ]);

        $this->actingAs($reseller)->get(route('cart.index'))->assertForbidden();

        $profile->update(['review_status' => 'approved']);

        $this->actingAs($reseller)->get(route('cart.index'))->assertOk();
    }

    public function test_cart_items_cannot_be_changed_by_another_user(): void
    {
        $this->seedMarketplace();
        $owner = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $product = $this->createProduct();
        $this->actingAs($owner)->post(route('cart.items.store', $product), ['quantity' => '1']);
        $item = CartItem::query()->firstOrFail();

        $this->actingAs($otherBuyer)
            ->put(route('cart.items.update', $item), ['quantity' => '2'])
            ->assertNotFound();

        $this->assertSame('1.000', $item->fresh()->quantity);
    }

    public function test_buyer_sees_cart_and_notification_controls_in_the_marketplace_header(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        $product = $this->createProduct();
        $this->actingAs($buyer)->post(route('cart.items.store', $product), ['quantity' => '1']);

        $this->actingAs($buyer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('cart.index').'"', false)
            ->assertSee('Keranjang, 1 jenis produk')
            ->assertSee('href="'.route('notifications.index').'"', false);
    }

    private function seedMarketplace(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(CategorySeeder::class);
    }

    private function createBuyer(): User
    {
        $buyer = User::factory()->create();
        $buyer->roles()->attach(Role::query()->where('slug', 'buyer')->firstOrFail());

        return $buyer;
    }

    private function createProduct(array $overrides = []): Product
    {
        $seller = User::factory()->create();
        $farmer = FarmerProfile::create([
            'user_id' => $seller->id,
            'farm_name' => 'Kebun Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
        ]);
        $category = Category::query()->where('slug', 'sayuran')->firstOrFail();

        return Product::create(array_merge([
            'farmer_profile_id' => $farmer->id,
            'category_id' => $category->id,
            'name' => 'Tomat Segar',
            'description' => 'Tomat dari kebun uji.',
            'unit_code' => 'kg',
            'price_idr' => 15000,
            'stock_quantity' => 10,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now()->subMinute(),
            'expires_at' => now()->addDays(7),
        ], $overrides));
    }
}
