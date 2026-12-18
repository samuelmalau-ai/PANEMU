<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_submit_cart_and_prices_are_snapshotted(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createUserWithRole('buyer');
        $product = $this->createProduct();
        $this->addToCart($buyer, $product, 2);

        $response = $this->actingAs($buyer)
            ->post(route('cart.purchase-requests.store'));

        $purchaseRequest = PurchaseRequest::query()->with('items')->firstOrFail();
        $response->assertRedirect(route('purchase-requests.show', $purchaseRequest));
        $this->assertSame($buyer->id, $purchaseRequest->buyer_id);
        $this->assertSame($product->farmerProfile->user_id, $purchaseRequest->seller_id);
        $this->assertSame(30000, $purchaseRequest->total_amount_idr);
        $this->assertSame('Tomat Segar', $purchaseRequest->items->first()->product_name);
        $this->assertSame(15000, $purchaseRequest->items->first()->unit_price_idr);
        $this->assertSame('2.000', $purchaseRequest->items->first()->quantity);
        $this->assertDatabaseHas('purchase_request_status_history', [
            'purchase_request_id' => $purchaseRequest->id,
            'actor_user_id' => $buyer->id,
            'from_status' => null,
            'to_status' => 'pending',
        ]);
        $this->assertDatabaseCount('cart_items', 0);

        $seller = User::query()->findOrFail($purchaseRequest->seller_id);
        $this->actingAs($buyer)
            ->get(route('purchase-requests.index'))
            ->assertOk()
            ->assertSee($purchaseRequest->reference());
        $this->actingAs($seller)
            ->get(route('seller.management.index'))
            ->assertOk()
            ->assertSee($purchaseRequest->reference())
            ->assertSee($buyer->name);

        $product->update(['name' => 'Tomat Baru', 'price_idr' => 18000]);
        $this->assertSame('Tomat Segar', $purchaseRequest->items->first()->fresh()->product_name);
        $this->assertSame(15000, $purchaseRequest->items->first()->fresh()->unit_price_idr);
    }

    public function test_purchase_request_snapshots_the_wholesale_price_at_its_quantity_threshold(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createUserWithRole('buyer');
        $product = $this->createProduct([
            'wholesale_price_idr' => 12000,
            'wholesale_minimum_quantity' => 10,
        ]);
        $this->addToCart($buyer, $product, 10);

        $this->actingAs($buyer)->post(route('cart.purchase-requests.store'));

        $purchaseRequest = PurchaseRequest::query()->with('items')->firstOrFail();
        $item = $purchaseRequest->items->firstOrFail();

        $this->assertSame(120000, $purchaseRequest->total_amount_idr);
        $this->assertSame(12000, $item->unit_price_idr);
        $this->assertSame(120000, $item->line_total_idr);
    }

    public function test_purchase_request_rejects_cart_with_products_from_multiple_sellers(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createUserWithRole('buyer');
        $this->addToCart($buyer, $this->createProduct(), 1);
        $this->addToCart($buyer, $this->createProduct(), 1);

        $this->actingAs($buyer)
            ->from(route('cart.index'))
            ->post(route('cart.purchase-requests.store'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('purchase_requests', 0);
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_request_rechecks_stock_after_product_was_added_to_cart(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createUserWithRole('buyer');
        $product = $this->createProduct(['stock_quantity' => 2]);
        $this->addToCart($buyer, $product, 2);
        $product->update(['stock_quantity' => 1]);

        $this->actingAs($buyer)
            ->from(route('cart.index'))
            ->post(route('cart.purchase-requests.store'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('purchase_requests', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_seller_can_accept_and_complete_own_request_but_not_another_sellers_request(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createUserWithRole('buyer');
        $product = $this->createProduct();
        $this->addToCart($buyer, $product, 1);
        $this->actingAs($buyer)->post(route('cart.purchase-requests.store'));
        $purchaseRequest = PurchaseRequest::query()->firstOrFail();
        $seller = User::query()->findOrFail($purchaseRequest->seller_id);
        $otherSeller = $this->createUserWithRole('farmer');
        FarmerProfile::create([
            'user_id' => $otherSeller->id,
            'farm_name' => 'Kebun Lain',
            'phone' => '081234567891',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
        ]);

        $this->actingAs($otherSeller)
            ->get(route('seller.management.show', $purchaseRequest))
            ->assertNotFound();

        $this->actingAs($otherSeller)
            ->post(route('seller.management.status', $purchaseRequest), ['action' => 'accept'])
            ->assertNotFound();

        $this->actingAs($seller)
            ->post(route('seller.management.status', $purchaseRequest), ['action' => 'accept'])
            ->assertRedirect(route('seller.management.show', $purchaseRequest));

        $this->assertSame('accepted', $purchaseRequest->fresh()->status);
        $this->assertDatabaseHas('purchase_request_status_history', [
            'purchase_request_id' => $purchaseRequest->id,
            'from_status' => 'pending',
            'to_status' => 'accepted',
        ]);

        $this->actingAs($seller)
            ->post(route('seller.management.status', $purchaseRequest), ['action' => 'complete'])
            ->assertRedirect(route('seller.management.show', $purchaseRequest));

        $this->assertSame('completed', $purchaseRequest->fresh()->status);
        $this->assertDatabaseHas('purchase_request_status_history', [
            'purchase_request_id' => $purchaseRequest->id,
            'from_status' => 'accepted',
            'to_status' => 'completed',
        ]);
    }

    public function test_buyer_can_cancel_pending_request_but_cannot_cancel_after_seller_accepts(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createUserWithRole('buyer');
        $product = $this->createProduct();
        $this->addToCart($buyer, $product, 1);
        $this->actingAs($buyer)->post(route('cart.purchase-requests.store'));
        $purchaseRequest = PurchaseRequest::query()->firstOrFail();

        $this->actingAs($buyer)
            ->post(route('purchase-requests.cancel', $purchaseRequest), ['note' => 'Berubah pikiran'])
            ->assertRedirect(route('purchase-requests.show', $purchaseRequest));

        $this->assertSame('cancelled', $purchaseRequest->fresh()->status);
        $this->assertDatabaseHas('purchase_request_status_history', [
            'purchase_request_id' => $purchaseRequest->id,
            'from_status' => 'pending',
            'to_status' => 'cancelled',
            'note' => 'Berubah pikiran',
        ]);

        $this->addToCart($buyer, $product, 1);
        $this->actingAs($buyer)->post(route('cart.purchase-requests.store'));
        $anotherRequest = PurchaseRequest::query()->where('status', 'pending')->firstOrFail();
        $seller = User::query()->findOrFail($anotherRequest->seller_id);
        $this->actingAs($seller)->post(route('seller.management.status', $anotherRequest), ['action' => 'accept']);

        $this->actingAs($buyer)
            ->post(route('purchase-requests.cancel', $anotherRequest))
            ->assertSessionHasErrors('status');

        $this->assertSame('accepted', $anotherRequest->fresh()->status);
    }

    public function test_seller_can_reject_with_reason_and_pages_hide_customer_contact_details(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createUserWithRole('buyer');
        $product = $this->createProduct();
        $this->addToCart($buyer, $product, 1);
        $this->actingAs($buyer)->post(route('cart.purchase-requests.store'));
        $purchaseRequest = PurchaseRequest::query()->firstOrFail();
        $seller = User::query()->findOrFail($purchaseRequest->seller_id);

        $this->actingAs($seller)
            ->get(route('seller.management.show', $purchaseRequest))
            ->assertOk()
            ->assertSee($buyer->name)
            ->assertDontSee($buyer->email);

        $this->actingAs($buyer)
            ->get(route('purchase-requests.show', $purchaseRequest))
            ->assertOk()
            ->assertSee($purchaseRequest->reference())
            ->assertSee('Rincian harga dan jumlah disimpan sebagai snapshot');

        $this->actingAs($seller)
            ->post(route('seller.management.status', $purchaseRequest), [
                'action' => 'reject',
                'reason' => 'Stok saat ini belum tersedia.',
            ])
            ->assertRedirect(route('seller.management.show', $purchaseRequest));

        $this->assertSame('rejected', $purchaseRequest->fresh()->status);
        $this->assertDatabaseHas('purchase_request_status_history', [
            'purchase_request_id' => $purchaseRequest->id,
            'from_status' => 'pending',
            'to_status' => 'rejected',
            'note' => 'Stok saat ini belum tersedia.',
        ]);
    }

    private function seedMarketplace(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
    }

    private function createUserWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());

        return $user;
    }

    private function createProduct(array $overrides = []): Product
    {
        $seller = $this->createUserWithRole('farmer');
        $farmer = FarmerProfile::create([
            'user_id' => $seller->id,
            'farm_name' => 'Kebun Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
        ]);

        return Product::create(array_merge([
            'farmer_profile_id' => $farmer->id,
            'category_id' => Category::query()->where('slug', 'sayuran')->value('id'),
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

    private function addToCart(User $buyer, Product $product, int $quantity): void
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $buyer->id]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);
    }
}
