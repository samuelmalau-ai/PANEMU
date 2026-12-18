<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_an_active_product_without_prototype_values(): void
    {
        $this->seed(CategorySeeder::class);
        [$product, $sellerProfile] = $this->createProduct([
            'wholesale_price_idr' => 12000,
            'wholesale_minimum_quantity' => 10,
        ]);
        $image = ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => 'products/tomat.jpg',
            'alt_text' => 'Tomat kebun segar',
            'sort_order' => 0,
        ]);

        $this->get(route('marketplace.products.show', $product))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Tomat kebun segar')
            ->assertSee(Storage::url($image->path), false)
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 12.000')
            ->assertSee('10 kg')
            ->assertSee($sellerProfile->farm_name)
            ->assertSee(route('marketplace.sellers.show', [
                'sellerType' => 'farmer',
                'sellerProfile' => $sellerProfile->id,
            ]), false)
            ->assertDontSee('128 ulasan')
            ->assertDontSee('Escrow PANEMU')
            ->assertDontSee('Poktan Tunas Jaya');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('marketplace.products.show', $product), false);
    }

    public function test_active_buyer_can_submit_the_selected_quantity_to_the_existing_cart_route(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        [$product] = $this->createProduct();
        $buyer = User::factory()->create();
        $buyer->roles()->attach(Role::query()->where('slug', 'buyer')->firstOrFail());

        $this->actingAs($buyer)
            ->get(route('marketplace.products.show', $product))
            ->assertOk()
            ->assertSee('name="quantity"', false)
            ->assertSee('action="'.route('cart.items.store', $product).'"', false);
    }

    public function test_expired_listing_shows_an_unavailable_state_without_purchase_controls(): void
    {
        $this->seed(CategorySeeder::class);
        [$product] = $this->createProduct([
            'expires_at' => now()->subSecond(),
        ]);

        $this->get(route('marketplace.products.show', $product))
            ->assertStatus(410)
            ->assertSee('Produk ini sudah kedaluwarsa')
            ->assertDontSee(route('cart.items.store', $product));
    }

    public function test_product_below_its_minimum_available_stock_cannot_be_added_to_cart(): void
    {
        $this->seed(CategorySeeder::class);
        [$product] = $this->createProduct([
            'minimum_purchase_quantity' => 2,
            'stock_quantity' => 1,
        ]);

        $this->get(route('marketplace.products.show', $product))
            ->assertOk()
            ->assertSee('Stok belum mencukupi minimum pembelian')
            ->assertDontSee(route('cart.items.store', $product));
    }

    public function test_public_seller_profile_lists_only_active_products_and_hides_private_contacts(): void
    {
        $this->seed(CategorySeeder::class);
        [$product, $sellerProfile] = $this->createProduct();
        $sellerProfile->update([
            'description' => 'Usaha tani keluarga di Bandung.',
            'phone' => '081234567890',
            'address' => 'Alamat rumah yang tidak boleh ditampilkan',
        ]);
        $expiredProduct = $this->createProduct([
            'farmer_profile_id' => $sellerProfile->id,
            'name' => 'Produk Kedaluwarsa',
            'expires_at' => now()->subDay(),
        ])[0];

        $this->get(route('marketplace.sellers.show', [
            'sellerType' => 'farmer',
            'sellerProfile' => $sellerProfile->id,
        ]))
            ->assertOk()
            ->assertSee($sellerProfile->farm_name)
            ->assertSee($sellerProfile->description)
            ->assertSee($product->name)
            ->assertDontSee($expiredProduct->name)
            ->assertDontSee($sellerProfile->phone)
            ->assertDontSee($sellerProfile->address);
    }

    /**
     * @return array{0: Product, 1: FarmerProfile}
     */
    private function createProduct(array $overrides = []): array
    {
        $sellerProfile = FarmerProfile::query()->find($overrides['farmer_profile_id'] ?? null);
        if ($sellerProfile === null) {
            $sellerProfile = FarmerProfile::query()->create([
                'user_id' => User::factory()->create()->id,
                'farm_name' => 'Kebun Uji',
                'description' => 'Hasil tani segar dari kebun.',
                'phone' => '081234567890',
                'province' => 'Jawa Barat',
                'city' => 'Bandung',
                'address' => 'Alamat privat',
            ]);
        }

        $productOverrides = $overrides;
        unset($productOverrides['farmer_profile_id']);

        $product = Product::query()->create(array_merge([
            'farmer_profile_id' => $sellerProfile->id,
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
            'expires_at' => now()->addDays(6),
        ], $productOverrides));

        return [$product, $sellerProfile];
    }
}
