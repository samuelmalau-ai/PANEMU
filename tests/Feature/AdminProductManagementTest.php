<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ProductReviewedNotification;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_products_and_approve_a_pending_product(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $admin = $this->userWithRole('admin');
        $seller = $this->userWithRole('farmer');
        $product = $this->createProduct($seller, 'Tomat Menunggu');
        $approvedProduct = $this->createProduct($seller, 'Tomat Disetujui', 'approved', 'published');

        $this->actingAs($admin)
            ->get(route('admin.products.index', ['status' => 'pending_review']))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Tomat Menunggu')
            ->assertDontSee('Tomat Disetujui')
            ->assertSee('Lihat Detail Produk');

        $this->actingAs($admin)
            ->get(route('admin.products.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Tomat Disetujui')
            ->assertDontSee('Tomat Menunggu');

        $this->actingAs($admin)
            ->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee('Tomat Menunggu')
            ->assertSee('Setujui Produk')
            ->assertSee('Tolak Produk')
            ->assertSee('Alasan penolakan');

        $beforeDecision = now();
        $this->actingAs($admin)
            ->post(route('admin.products.approve', $product))
            ->assertRedirect(route('admin.products.index', ['status' => 'pending_review']));

        $reviewedProduct = $product->fresh();
        $this->assertSame('approved', $reviewedProduct->moderation_status);
        $this->assertSame('published', $reviewedProduct->status);
        $this->assertNotNull($reviewedProduct->published_at);
        $this->assertNotNull($reviewedProduct->expires_at);
        $this->assertSame(7, (int) round($reviewedProduct->published_at->diffInDays($reviewedProduct->expires_at, true)));
        $this->assertDatabaseHas('product_moderation_histories', [
            'product_id' => $product->id,
            'admin_id' => $admin->id,
            'decision' => 'approved',
            'reason' => null,
        ]);
        $history = $product->moderationHistories()->firstOrFail();
        $this->assertGreaterThanOrEqual($beforeDecision->timestamp, $history->decided_at->timestamp);
        $this->assertSame('approved', $history->decision);
        $this->assertDatabaseHas('product_listing_histories', [
            'product_id' => $product->id,
            'published_at' => $reviewedProduct->published_at->toDateTimeString(),
            'expires_at' => $reviewedProduct->expires_at->toDateTimeString(),
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $seller->id,
            'type' => ProductReviewedNotification::class,
        ]);
    }

    public function test_admin_rejection_requires_a_reason_and_records_decision_and_notification(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $admin = $this->userWithRole('admin');
        $seller = $this->userWithRole('farmer');
        $product = $this->createProduct($seller, 'Cabai Menunggu');

        $this->actingAs($admin)
            ->post(route('admin.products.reject', $product))
            ->assertSessionHasErrors('reason');

        $this->assertSame('pending_review', $product->fresh()->moderation_status);
        $this->assertDatabaseCount('product_moderation_histories', 0);

        $this->actingAs($admin)
            ->post(route('admin.products.reject', $product), ['reason' => 'Foto produk belum menunjukkan kondisi barang.'])
            ->assertRedirect(route('admin.products.index', ['status' => 'pending_review']));

        $this->assertSame('rejected', $product->fresh()->moderation_status);
        $this->assertSame('draft', $product->fresh()->status);
        $this->assertNull($product->fresh()->published_at);
        $this->assertDatabaseHas('product_moderation_histories', [
            'product_id' => $product->id,
            'admin_id' => $admin->id,
            'decision' => 'rejected',
            'reason' => 'Foto produk belum menunjukkan kondisi barang.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $seller->id,
            'type' => ProductReviewedNotification::class,
        ]);
    }

    public function test_non_admin_cannot_access_product_management_or_review_actions(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $buyer = $this->userWithRole('buyer');
        $seller = $this->userWithRole('farmer');
        $product = $this->createProduct($seller, 'Produk Terlindungi');

        $this->actingAs($buyer)
            ->get(route('admin.products.index'))
            ->assertForbidden();
        $this->actingAs($buyer)
            ->post(route('admin.products.approve', $product))
            ->assertForbidden();

        $this->assertSame('pending_review', $product->fresh()->moderation_status);
    }

    public function test_unapproved_product_never_appears_in_marketplace_or_product_detail(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $seller = $this->userWithRole('farmer');
        $product = $this->createProduct($seller, 'Produk Belum Disetujui', 'pending_review', 'published');
        $product->update([
            'published_at' => now()->subMinute(),
            'expires_at' => now()->addDays(6),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Produk Belum Disetujui');
        $this->get(route('marketplace.products.show', $product))
            ->assertNotFound();
    }

    public function test_legacy_submitted_products_with_images_are_recovered_into_the_review_queue(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $seller = $this->userWithRole('farmer');
        $submitted = $this->createProduct($seller, 'Produk Lama dengan Foto', null);
        $submitted->images()->create([
            'path' => 'products/'.$submitted->id.'/foto.jpg',
            'alt_text' => $submitted->name,
            'sort_order' => 0,
        ]);
        $draftWithoutImage = $this->createProduct($seller, 'Draft Tanpa Foto', null);

        $migration = require database_path('migrations/2026_12_15_000002_recover_submitted_products_for_review.php');
        $migration->up();

        $this->assertSame('pending_review', $submitted->fresh()->moderation_status);
        $this->assertNull($draftWithoutImage->fresh()->moderation_status);
    }

    public function test_admin_product_detail_formats_quantities_and_uses_public_image_disk(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $admin = $this->userWithRole('admin');
        $seller = $this->userWithRole('farmer');
        $product = $this->createProduct($seller, 'Produk dengan Kuantitas Bulat');
        $product->update([
            'stock_quantity' => 100000,
            'minimum_purchase_quantity' => 1000,
            'wholesale_price_idr' => 9000,
            'wholesale_minimum_quantity' => 10001,
        ]);
        $imagePath = 'products/'.$product->id.'/foto.jpg';
        Storage::disk('public')->put($imagePath, 'image contents');
        $product->images()->create([
            'path' => $imagePath,
            'alt_text' => $product->name,
            'sort_order' => 0,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee('Harga satuan')
            ->assertSee('Stok tersedia')
            ->assertSee('100.000 kg')
            ->assertSee('Minimum pembelian (MOQ)')
            ->assertSee('1.000 kg')
            ->assertSee('Harga grosir')
            ->assertSee('Minimum pembelian grosir')
            ->assertSee('10.001 kg')
            ->assertDontSee('Stok / minimum')
            ->assertSee(Storage::disk('public')->url($imagePath), false);

        $this->assertTrue(Storage::disk('public')->exists($imagePath));
        $this->assertStringNotContainsString('100000.000', $response->getContent());
    }

    private function userWithRole(string $roleSlug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $roleSlug)->value('id'));

        return $user;
    }

    private function createProduct(
        User $seller,
        string $name,
        ?string $moderationStatus = 'pending_review',
        string $listingStatus = 'draft',
    ): Product {
        $profile = FarmerProfile::query()->firstOrCreate(
            ['user_id' => $seller->id],
            [
                'farm_name' => 'Kebun Uji',
                'phone' => '081234567890',
                'province' => 'Jawa Barat',
                'city' => 'Bandung',
                'review_status' => 'approved',
            ],
        );

        return Product::query()->create([
            'farmer_profile_id' => $profile->id,
            'category_id' => Category::query()->where('slug', 'sayuran')->value('id'),
            'name' => $name,
            'description' => 'Produk untuk pengujian moderasi.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => $listingStatus,
            'moderation_status' => $moderationStatus,
            'published_at' => $listingStatus === 'published' ? now()->subDay() : null,
            'expires_at' => $listingStatus === 'published' ? now()->addDays(6) : null,
        ]);
    }
}
