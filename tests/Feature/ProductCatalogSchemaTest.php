<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductListingHistory;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_seeder_can_be_run_more_than_once(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseHas('categories', [
            'name' => 'Sayuran',
            'slug' => 'sayuran',
        ]);
    }

    public function test_product_records_relate_to_farmer_category_images_and_listing_history(): void
    {
        $category = Category::create([
            'name' => 'Sayuran',
            'slug' => 'sayuran',
        ]);

        $farmer = FarmerProfile::create([
            'user_id' => User::factory()->create()->id,
            'farm_name' => 'Kebun Contoh',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
        ]);

        $product = Product::create([
            'farmer_profile_id' => $farmer->id,
            'category_id' => $category->id,
            'name' => 'Tomat',
            'description' => 'Tomat segar dari kebun.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 25,
            'minimum_purchase_quantity' => 2,
            'status' => 'draft',
            'moderation_status' => 'pending_review',
        ]);

        $image = $product->images()->create([
            'path' => 'products/tomat.jpg',
            'alt_text' => 'Tomat segar',
        ]);

        $listing = $product->listingHistory()->create([
            'published_at' => now(),
            'expires_at' => now()->addDays(7),
        ]);

        $this->assertInstanceOf(FarmerProfile::class, $product->farmerProfile);
        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertInstanceOf(ProductImage::class, $image);
        $this->assertInstanceOf(ProductListingHistory::class, $listing);
        $this->assertSame('25.000', $product->fresh()->stock_quantity);
    }
}
