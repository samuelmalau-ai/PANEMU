<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\ResellerProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_can_create_a_product_listing_pending_admin_review(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $farmer = $this->createSeller('farmer');

        $this->actingAs($farmer)
            ->post(route('seller.products.store'), $this->productInput('farmer'))
            ->assertRedirect(route('seller.products.index', ['seller_type' => 'farmer']))
            ->assertSessionHas('status');

        $product = Product::query()->where('name', 'Tomat Kebun')->firstOrFail();

        $this->assertSame('draft', $product->status);
        $this->assertSame('pending_review', $product->moderation_status);
        $this->assertNull($product->published_at);
        $this->assertNull($product->expires_at);
        $this->assertNotNull($product->farmer_profile_id);
        $this->assertNull($product->reseller_profile_id);
        $this->assertSame('Kebun Uji', $product->farmerProfile->farm_name);
        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'alt_text' => 'Tomat Kebun',
            'sort_order' => 0,
        ]);
        Storage::disk('public')->assertExists($product->images()->firstOrFail()->path);

        $this->actingAs($farmer)
            ->get(route('seller.products.index'))
            ->assertOk()
            ->assertSee('Tomat Kebun')
            ->assertSee('Menunggu Peninjauan');
    }

    public function test_reseller_can_create_a_product_owned_by_their_separate_store_profile(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $reseller = $this->createSeller('reseller');

        $this->actingAs($reseller)
            ->post(route('seller.products.store'), $this->productInput('reseller'))
            ->assertRedirect(route('seller.products.index', ['seller_type' => 'reseller']))
            ->assertSessionHas('status');

        $product = Product::query()->where('name', 'Tomat Kebun')->firstOrFail();

        $this->assertSame('draft', $product->status);
        $this->assertSame('pending_review', $product->moderation_status);
        $this->assertNull($product->farmer_profile_id);
        $this->assertNotNull($product->reseller_profile_id);
        $this->assertSame('Toko Uji', $product->resellerProfile->store_name);
        $this->assertSame('Bandung', $product->sellerCity());
        $this->assertSame('Jawa Barat', $product->sellerProvince());
    }

    public function test_seller_can_configure_a_single_wholesale_price_and_quantity_threshold(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $farmer = $this->createSeller('farmer');
        $input = $this->productInput('farmer');
        $input['wholesale_price_idr'] = '9000';
        $input['wholesale_minimum_quantity'] = '10';

        $this->actingAs($farmer)
            ->post(route('seller.products.store'), $input)
            ->assertRedirect(route('seller.products.index', ['seller_type' => 'farmer']));

        $product = Product::query()->where('name', 'Tomat Kebun')->firstOrFail();
        $this->assertSame(9000, $product->wholesale_price_idr);
        $this->assertSame('10.000', $product->wholesale_minimum_quantity);
    }

    public function test_seller_cannot_set_an_invalid_wholesale_price_or_threshold(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $farmer = $this->createSeller('farmer');
        $input = $this->productInput('farmer');
        $input['wholesale_price_idr'] = '15000';
        $input['wholesale_minimum_quantity'] = '0.5';

        $this->actingAs($farmer)
            ->post(route('seller.products.store'), $input)
            ->assertSessionHasErrors(['wholesale_price_idr', 'wholesale_minimum_quantity']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_form_requires_between_one_and_six_photos_and_uses_the_mvp_fields(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $farmer = $this->createSeller('farmer');

        $this->actingAs($farmer)
            ->get(route('seller.products.create'))
            ->assertOk()
            ->assertSee('Tambah Produk')
            ->assertSee('Foto hasil panen')
            ->assertSee('Harga, satuan, dan stok')
            ->assertSee('Harga grosir (opsional)')
            ->assertSee('Minimum pembelian grosir')
            ->assertSee('Kebijakan tayang')
            ->assertSee('name="images[]"', false)
            ->assertDontSee('Produk saya')
            ->assertDontSee('Tingkatan Harga Grosir');

        $this->actingAs($farmer)
            ->get(route('seller.products.index'))
            ->assertOk()
            ->assertSee('Produk Saya')
            ->assertSee('Menunggu Peninjauan')
            ->assertDontSee('name="images[]"', false)
            ->assertDontSee('id="product-form"', false);

        $input = $this->productInput('farmer');
        $input['images'] = [];

        $this->actingAs($farmer)
            ->post(route('seller.products.store'), $input)
            ->assertSessionHasErrors('images');

        $input['images'] = array_map(
            fn (int $number) => UploadedFile::fake()->image("tomat-{$number}.jpg"),
            range(1, 7)
        );

        $this->post(route('seller.products.store'), $input)
            ->assertSessionHasErrors('images');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_produk_saya_filters_moderation_and_listing_lifecycle_separately(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $farmer = $this->createSeller('farmer');
        $profile = $farmer->farmerProfile()->firstOrFail();
        $categoryId = Category::query()->where('slug', 'sayuran')->value('id');

        $pending = $this->createProduct($profile, $categoryId, 'Menunggu Cabai', 'pending_review', 'draft');
        $active = $this->createProduct($profile, $categoryId, 'Tomat Aktif', 'approved', 'published', now()->addDay());
        $expired = $this->createProduct($profile, $categoryId, 'Wortel Kedaluwarsa', 'approved', 'published', now()->subDay());
        $rejected = $this->createProduct($profile, $categoryId, 'Produk Ditolak', 'rejected', 'draft');
        $rejected->moderationHistories()->create([
            'admin_id' => User::factory()->create()->id,
            'decision' => 'rejected',
            'reason' => 'Foto produk perlu diperjelas.',
            'decided_at' => now(),
        ]);

        $this->actingAs($farmer)
            ->get(route('seller.products.index', ['status' => 'pending_review']))
            ->assertOk()
            ->assertSee('Menunggu Cabai')
            ->assertDontSee('Tomat Aktif');

        $this->actingAs($farmer)
            ->get(route('seller.products.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Tomat Aktif')
            ->assertSee('Disetujui')
            ->assertSee('Masa tayang aktif')
            ->assertDontSee('Wortel Kedaluwarsa');

        $this->actingAs($farmer)
            ->get(route('seller.products.index', ['status' => 'expired']))
            ->assertOk()
            ->assertSee('Wortel Kedaluwarsa')
            ->assertSee('Masa tayang kedaluwarsa')
            ->assertDontSee('Tomat Aktif');

        $this->actingAs($farmer)
            ->get(route('seller.products.index', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('Produk Ditolak')
            ->assertSee('Alasan penolakan')
            ->assertSee('Foto produk perlu diperjelas.');
    }

    public function test_only_farmer_and_reseller_roles_can_manage_seller_products(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $buyer = $this->createSeller('buyer');

        $this->actingAs($buyer)
            ->get(route('seller.products.index'))
            ->assertForbidden();

        $this->actingAs($buyer)
            ->post(route('seller.products.store'), $this->productInput('farmer'))
            ->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }

    public function test_active_seller_sees_only_its_current_inventory_in_the_seller_summary(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $farmer = $this->createSeller('farmer');
        $profile = $farmer->farmerProfile()->firstOrFail();
        $categoryId = Category::query()->where('slug', 'sayuran')->value('id');

        Product::create([
            'farmer_profile_id' => $profile->id,
            'category_id' => $categoryId,
            'name' => 'Tomat Kebun',
            'description' => 'Tomat yang sedang ditawarkan.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 12.5,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now()->subHour(),
            'expires_at' => now()->addDays(6),
        ]);

        Product::create([
            'farmer_profile_id' => $profile->id,
            'category_id' => $categoryId,
            'name' => 'Wortel Menunggu Tinjauan',
            'description' => 'Belum disetujui admin.',
            'unit_code' => 'kg',
            'price_idr' => 10000,
            'stock_quantity' => 5,
            'minimum_purchase_quantity' => 1,
            'status' => 'draft',
            'moderation_status' => 'pending_review',
        ]);

        $otherFarmer = $this->createSeller('farmer');
        $otherProfile = $this->createFarmerProfile($otherFarmer, 'Kebun Lain');
        Product::create([
            'farmer_profile_id' => $otherProfile->id,
            'category_id' => $categoryId,
            'name' => 'Stok Milik Penjual Lain',
            'description' => 'Tidak boleh muncul pada ringkasan akun ini.',
            'unit_code' => 'kg',
            'price_idr' => 9000,
            'stock_quantity' => 900,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now()->subHour(),
            'expires_at' => now()->addDays(6),
        ]);

        $this->actingAs($farmer)
            ->get(route('seller.application.create'))
            ->assertOk()
            ->assertSee('Ringkasan usaha')
            ->assertSee('Ringkasan produk dan stok')
            ->assertSee('data-add-product-link', false)
            ->assertSee(route('seller.products.index'), false)
            ->assertSee('Total produk')
            ->assertSee('Produk tersedia')
            ->assertSee('Menunggu tinjauan')
            ->assertSee('12,500')
            ->assertSee('Tomat Kebun')
            ->assertSee('Data penjualan dan omzet belum tersedia')
            ->assertDontSee('Stok Milik Penjual Lain');
    }

    public function test_reseller_listing_is_searchable_and_displays_its_own_store(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $reseller = $this->createSeller('reseller');
        $profile = $reseller->resellerProfile()->firstOrFail();
        $profile->update(['store_name' => 'Toko Hasil Tani']);

        Product::create([
            'reseller_profile_id' => $profile->id,
            'category_id' => Category::query()->where('slug', 'sayuran')->value('id'),
            'name' => 'Tomat Reseller',
            'description' => 'Tomat pilihan.',
            'unit_code' => 'kg',
            'price_idr' => 13000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now(),
            'expires_at' => now()->addDays(6),
        ]);

        $this->get(route('home', ['q' => 'Toko Hasil Tani', 'province' => 'Jawa Barat']))
            ->assertOk()
            ->assertSee('Tomat Reseller')
            ->assertSee('Toko Hasil Tani')
            ->assertSee('Bandung, Jawa Barat');

        $this->actingAs($reseller)
            ->get(route('seller.application.create'))
            ->assertOk()
            ->assertSee('Ringkasan produk dan stok')
            ->assertSee('Tomat Reseller')
            ->assertSee('20,000');
    }

    public function test_seller_sees_edit_link_in_produk_saya_and_can_update_published_product_without_resetting_expiration(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');

        $farmer = $this->createSeller('farmer');
        $profile = $this->createFarmerProfile($farmer);
        $sayuranId = Category::query()->where('slug', 'sayuran')->value('id');
        $rempahId = Category::query()->where('slug', 'rempah')->value('id');

        $publishedAt = now()->subDays(5);
        $expiresAt = now()->addDays(2);

        $product = Product::create([
            'farmer_profile_id' => $profile->id,
            'category_id' => $sayuranId,
            'name' => 'Bawang Merah Brebes',
            'description' => 'Bawang merah kering jemur.',
            'unit_code' => 'kg',
            'price_idr' => 32000,
            'stock_quantity' => 100,
            'minimum_purchase_quantity' => 5,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => $publishedAt,
            'expires_at' => $expiresAt,
        ]);

        $photo1Path = UploadedFile::fake()->image('foto-1.jpg')->store('products/'.$product->id, 'public');
        $photo2Path = UploadedFile::fake()->image('foto-2.jpg')->store('products/'.$product->id, 'public');
        $photo1 = $product->images()->create(['path' => $photo1Path, 'alt_text' => $product->name, 'sort_order' => 0]);
        $photo2 = $product->images()->create(['path' => $photo2Path, 'alt_text' => $product->name, 'sort_order' => 1]);

        $this->actingAs($farmer)
            ->get(route('seller.products.index'))
            ->assertOk()
            ->assertSee(route('seller.products.edit', $product), false)
            ->assertSee('Edit produk');

        $this->actingAs($farmer)
            ->get(route('seller.products.edit', $product))
            ->assertOk()
            ->assertSee('Edit Produk')
            ->assertSee('Bawang Merah Brebes')
            ->assertSee('Status &amp; Masa Tayang', false)
            ->assertSee('tidak mereset')
            ->assertDontSee('Tingkatan Harga Grosir')
            ->assertDontSee('material-symbols-outlined', false);

        $replacementFile = UploadedFile::fake()->image('foto-2-baru.png');
        $addedFile = UploadedFile::fake()->image('foto-3.webp');

        $this->actingAs($farmer)
            ->put(route('seller.products.update', $product), [
                'category_id' => $rempahId,
                'name' => 'Bawang Merah Brebes Super',
                'description' => 'Deskripsi terbaru bawang merah brebes super.',
                'unit_code' => 'karung',
                'price_idr' => 29500,
                'wholesale_price_idr' => 25000,
                'stock_quantity' => 420,
                'minimum_purchase_quantity' => 10,
                'wholesale_minimum_quantity' => 25,
                'primary_image_id' => $photo2->id,
                'remove_image_ids' => [$photo1->id],
                'replace_images' => [$photo2->id => $replacementFile],
                'new_images' => [$addedFile],
            ])
            ->assertRedirect(route('seller.products.edit', $product))
            ->assertSessionHas('status');

        $fresh = $product->fresh(['images']);
        $this->assertSame('Bawang Merah Brebes Super', $fresh->name);
        $this->assertSame($rempahId, $fresh->category_id);
        $this->assertSame('karung', $fresh->unit_code);
        $this->assertSame(29500, $fresh->price_idr);
        $this->assertSame(25000, $fresh->wholesale_price_idr);
        $this->assertSame('420.000', $fresh->stock_quantity);
        $this->assertSame('10.000', $fresh->minimum_purchase_quantity);
        $this->assertSame('25.000', $fresh->wholesale_minimum_quantity);
        $this->assertSame('published', $fresh->status);
        $this->assertSame($publishedAt->timestamp, $fresh->published_at->timestamp);
        $this->assertSame($expiresAt->timestamp, $fresh->expires_at->timestamp);

        $this->assertCount(2, $fresh->images);
        $this->assertSame($photo2->id, $fresh->images->first()->id);
        $this->assertSame(0, $fresh->images->first()->sort_order);
        $this->assertSame(1, $fresh->images->last()->sort_order);
        $this->assertNotSame($photo2Path, $fresh->images->first()->path);

        Storage::disk('public')->assertMissing($photo1Path);
        Storage::disk('public')->assertMissing($photo2Path);
        Storage::disk('public')->assertExists($fresh->images->first()->path);
        Storage::disk('public')->assertExists($fresh->images->last()->path);
    }

    public function test_edit_product_validates_photo_limits_and_stock_and_resubmits_rejected_products(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');

        $farmer = $this->createSeller('farmer');
        $profile = $this->createFarmerProfile($farmer);
        $categoryId = Category::query()->where('slug', 'sayuran')->value('id');

        $product = Product::create([
            'farmer_profile_id' => $profile->id,
            'category_id' => $categoryId,
            'name' => 'Cabai Merah Keriting',
            'description' => 'Cabai awal.',
            'unit_code' => 'kg',
            'price_idr' => 45000,
            'stock_quantity' => 30,
            'minimum_purchase_quantity' => 2,
            'status' => 'draft',
            'moderation_status' => 'rejected',
        ]);
        $photo = $product->images()->create([
            'path' => UploadedFile::fake()->image('cabai.jpg')->store('products/'.$product->id, 'public'),
            'alt_text' => $product->name,
            'sort_order' => 0,
        ]);

        // Cannot remove the last remaining photo
        $this->actingAs($farmer)
            ->put(route('seller.products.update', $product), [
                'category_id' => $categoryId,
                'name' => 'Cabai Merah Keriting',
                'description' => 'Cabai revisi.',
                'unit_code' => 'kg',
                'price_idr' => 45000,
                'stock_quantity' => 30,
                'minimum_purchase_quantity' => 2,
                'remove_image_ids' => [$photo->id],
            ])
            ->assertSessionHasErrors('images');

        Storage::disk('public')->assertExists($photo->path);

        // Cannot exceed 6 total photos (1 existing + 6 new = 7)
        $this->actingAs($farmer)
            ->put(route('seller.products.update', $product), [
                'category_id' => $categoryId,
                'name' => 'Cabai Merah Keriting',
                'description' => 'Cabai revisi.',
                'unit_code' => 'kg',
                'price_idr' => 45000,
                'stock_quantity' => 30,
                'minimum_purchase_quantity' => 2,
                'new_images' => array_map(
                    fn (int $i) => UploadedFile::fake()->image("extra-{$i}.jpg"),
                    range(1, 6),
                ),
            ])
            ->assertSessionHasErrors('images');

        // Minimum purchase > stock when stock > 0 is rejected
        $this->actingAs($farmer)
            ->put(route('seller.products.update', $product), [
                'category_id' => $categoryId,
                'name' => 'Cabai Merah Keriting',
                'description' => 'Cabai revisi.',
                'unit_code' => 'kg',
                'price_idr' => 45000,
                'stock_quantity' => 5,
                'minimum_purchase_quantity' => 10,
            ])
            ->assertSessionHasErrors('minimum_purchase_quantity');

        // Valid edit on rejected product allows setting stock to 0 and resubmits to pending_review
        $this->actingAs($farmer)
            ->put(route('seller.products.update', $product), [
                'category_id' => $categoryId,
                'name' => 'Cabai Merah Keriting Revisi',
                'description' => 'Sudah diperbaiki sesuai catatan admin.',
                'unit_code' => 'kg',
                'price_idr' => 42000,
                'stock_quantity' => 0,
                'minimum_purchase_quantity' => 2,
            ])
            ->assertRedirect(route('seller.products.edit', $product))
            ->assertSessionHas('status');

        $fresh = $product->fresh();
        $this->assertSame('draft', $fresh->status);
        $this->assertSame('pending_review', $fresh->moderation_status);
        $this->assertSame('0.000', $fresh->stock_quantity);
        $this->assertSame('Cabai Merah Keriting Revisi', $fresh->name);
    }

    public function test_seller_can_republish_expired_product_after_confirming_stock_and_quality(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');

        $farmer = $this->createSeller('farmer');
        $profile = $this->createFarmerProfile($farmer);
        $categoryId = Category::query()->where('slug', 'sayuran')->value('id');

        $oldPublishedAt = now()->subDays(9);
        $oldExpiresAt = now()->subDays(2);

        $product = Product::create([
            'farmer_profile_id' => $profile->id,
            'category_id' => $categoryId,
            'name' => 'Kentang Dieng',
            'description' => 'Kentang kualitas super.',
            'unit_code' => 'kg',
            'price_idr' => 18000,
            'stock_quantity' => 50,
            'minimum_purchase_quantity' => 5,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => $oldPublishedAt,
            'expires_at' => $oldExpiresAt,
        ]);
        $product->images()->create([
            'path' => UploadedFile::fake()->image('kentang.jpg')->store('products/'.$product->id, 'public'),
            'alt_text' => $product->name,
            'sort_order' => 0,
        ]);
        $initialHistory = $product->listingHistory()->create([
            'published_at' => $oldPublishedAt,
            'expires_at' => $oldExpiresAt,
        ]);

        // Must check both confirmations
        $this->actingAs($farmer)
            ->post(route('seller.products.republish', $product), [
                'confirm_stock' => '1',
            ])
            ->assertSessionHasErrors('confirm_quality');

        // Confirming both republishes for 7 new days and records listing history
        $this->actingAs($farmer)
            ->post(route('seller.products.republish', $product), [
                'confirm_stock' => '1',
                'confirm_quality' => '1',
            ])
            ->assertRedirect(route('seller.products.edit', $product))
            ->assertSessionHas('status');

        $fresh = $product->fresh();
        $this->assertTrue($fresh->expires_at->isFuture());
        $this->assertSame(7, (int) round($fresh->published_at->diffInDays($fresh->expires_at, true)));
        $this->assertNotNull($initialHistory->fresh()->ended_at);
        $this->assertSame(2, $fresh->listingHistory()->count());

        // Cannot republish again while still active
        $this->actingAs($farmer)
            ->post(route('seller.products.republish', $product), [
                'confirm_stock' => '1',
                'confirm_quality' => '1',
            ])
            ->assertSessionHasErrors('republish');
    }

    public function test_other_sellers_and_buyers_cannot_edit_or_republish_another_sellers_product(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $owner = $this->createSeller('farmer');
        $ownerProfile = $this->createFarmerProfile($owner);
        $otherFarmer = $this->createSeller('farmer');
        $this->createFarmerProfile($otherFarmer, 'Kebun Tetangga');
        $buyer = $this->createSeller('buyer');

        $categoryId = Category::query()->where('slug', 'sayuran')->value('id');
        $product = Product::create([
            'farmer_profile_id' => $ownerProfile->id,
            'category_id' => $categoryId,
            'name' => 'Jagung Manis',
            'description' => 'Jagung manis segar.',
            'unit_code' => 'kg',
            'price_idr' => 9000,
            'stock_quantity' => 40,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now()->subDays(8),
            'expires_at' => now()->subDay(),
        ]);

        foreach ([$otherFarmer, $buyer] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->get(route('seller.products.edit', $product))
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->put(route('seller.products.update', $product), [
                    'category_id' => $categoryId,
                    'name' => 'Jagung Diretas',
                    'description' => 'Tidak sah.',
                    'unit_code' => 'kg',
                    'price_idr' => 1,
                    'stock_quantity' => 1,
                    'minimum_purchase_quantity' => 1,
                ])
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->post(route('seller.products.republish', $product), [
                    'confirm_stock' => '1',
                    'confirm_quality' => '1',
                ])
                ->assertForbidden();
        }
    }

    public function test_suspended_or_archived_products_cannot_be_edited_or_republished(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $farmer = $this->createSeller('farmer');
        $profile = $this->createFarmerProfile($farmer);
        $categoryId = Category::query()->where('slug', 'sayuran')->value('id');

        $product = Product::create([
            'farmer_profile_id' => $profile->id,
            'category_id' => $categoryId,
            'name' => 'Produk Ditangguhkan',
            'description' => 'Sementara ditangguhkan.',
            'unit_code' => 'kg',
            'price_idr' => 15000,
            'stock_quantity' => 10,
            'minimum_purchase_quantity' => 1,
            'status' => 'suspended',
        ]);

        $this->actingAs($farmer)
            ->get(route('seller.products.edit', $product))
            ->assertOk()
            ->assertSee('Produk tidak dapat diedit');

        $this->actingAs($farmer)
            ->put(route('seller.products.update', $product), [
                'category_id' => $categoryId,
                'name' => 'Coba Ubah',
                'description' => 'Coba ubah.',
                'unit_code' => 'kg',
                'price_idr' => 15000,
                'stock_quantity' => 10,
                'minimum_purchase_quantity' => 1,
            ])
            ->assertSessionHasErrors('product');

        $this->actingAs($farmer)
            ->post(route('seller.products.republish', $product), [
                'confirm_stock' => '1',
                'confirm_quality' => '1',
            ])
            ->assertSessionHasErrors('republish');
    }

    private function createProduct(
        FarmerProfile $profile,
        int $categoryId,
        string $name,
        string $moderationStatus,
        string $listingStatus,
        ?Carbon $expiresAt = null,
    ): Product {
        return Product::create([
            'farmer_profile_id' => $profile->id,
            'category_id' => $categoryId,
            'name' => $name,
            'description' => 'Produk untuk pengujian status.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => $listingStatus,
            'moderation_status' => $moderationStatus,
            'published_at' => $listingStatus === 'published' ? now()->subDay() : null,
            'expires_at' => $expiresAt,
        ]);
    }

    private function createFarmerProfile(User $user, string $farmName = 'Kebun Uji'): FarmerProfile
    {
        return FarmerProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'farm_name' => $farmName,
                'phone' => '081234567890',
                'province' => 'Jawa Barat',
                'city' => 'Bandung',
                'district' => 'Coblong',
                'village' => 'Dago',
                'address' => 'Jalan Kebun No. 1',
                'review_status' => 'approved',
            ],
        );
    }

    private function createSeller(string $roleSlug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $roleSlug)->value('id'));

        if ($roleSlug === 'farmer') {
            $this->createFarmerProfile($user);
        } elseif ($roleSlug === 'reseller') {
            ResellerProfile::create([
                'user_id' => $user->id,
                'store_name' => 'Toko Uji',
                'phone' => '081234567890',
                'province' => 'Jawa Barat',
                'city' => 'Bandung',
                'review_status' => 'approved',
            ]);
        }

        return $user;
    }

    private function productInput(string $sellerType): array
    {
        return [
            'seller_type' => $sellerType,
            'seller_name' => $sellerType === 'farmer' ? 'Kebun Uji' : 'Toko Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'category_id' => Category::query()->where('slug', 'sayuran')->value('id'),
            'name' => 'Tomat Kebun',
            'description' => 'Tomat segar untuk pengujian.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'images' => [UploadedFile::fake()->image('tomat.jpg')],
        ];
    }
}
