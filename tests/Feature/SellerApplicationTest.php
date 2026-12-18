<?php

namespace Tests\Feature;

use App\Models\FarmerProfile;
use App\Models\ResellerProfile;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SellerApplicationReviewedNotification;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_submit_a_farmer_application_without_granting_seller_role(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $buyer = $this->createUserWithRole('buyer');

        $this->actingAs($buyer)
            ->post(route('seller.application.store'), $this->applicationInput('farmer'))
            ->assertRedirect(route('seller.application.create'))
            ->assertSessionHas('status');

        $profile = FarmerProfile::where('user_id', $buyer->id)->firstOrFail();
        $this->assertSame('pending', $profile->review_status);
        $this->assertSame('Kebun Uji', $profile->farm_name);
        $this->assertSame(['mon', 'wed', 'fri'], $profile->operating_days);
        $this->assertFalse($buyer->fresh()->roles()->where('slug', 'farmer')->exists());
        Storage::disk('public')->assertExists($profile->profile_image_path);

        $this->actingAs($buyer)
            ->get(route('seller.application.create'))
            ->assertOk()
            ->assertSee('Menunggu persetujuan admin')
            ->assertSee('Kebun Uji');

        $this->actingAs($buyer)
            ->get(route('seller.products.index'))
            ->assertForbidden();
    }

    public function test_reseller_application_is_created_with_a_separate_store_profile(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $buyer = $this->createUserWithRole('buyer');

        $this->actingAs($buyer)
            ->post(route('seller.application.store'), $this->applicationInput('reseller'))
            ->assertRedirect(route('seller.application.create'));

        $profile = ResellerProfile::where('user_id', $buyer->id)->firstOrFail();
        $this->assertSame('pending', $profile->review_status);
        $this->assertSame('Toko Uji', $profile->store_name);
        $this->assertFalse($buyer->fresh()->roles()->where('slug', 'reseller')->exists());
    }

    public function test_only_an_administrator_can_approve_a_seller_application(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        Storage::fake('public');
        $applicant = $this->createUserWithRole('buyer');
        $admin = $this->createUserWithRole('admin');
        $profile = ResellerProfile::create($this->profileAttributes('reseller', $applicant));

        $this->actingAs($applicant)
            ->post(route('admin.seller-applications.approve', ['sellerType' => 'reseller', 'profile' => $profile->id]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.seller-applications.approve', ['sellerType' => 'reseller', 'profile' => $profile->id]))
            ->assertRedirect(route('admin.seller-applications.index'))
            ->assertSessionHas('status');

        $this->assertSame('approved', $profile->fresh()->review_status);
        $this->assertSame($admin->id, $profile->fresh()->reviewed_by);
        $this->assertTrue($applicant->fresh()->roles()->where('slug', 'reseller')->exists());
        $this->assertTrue($applicant->fresh()->roles()->where('slug', 'buyer')->exists());
        $notification = $applicant->notifications()->firstOrFail();
        $this->assertSame(SellerApplicationReviewedNotification::class, $notification->type);
        $this->assertSame('Pengajuan Reseller Disetujui!', $notification->data['title']);
        $this->assertStringContainsString('fitur yang tersedia untuk Reseller', $notification->data['message']);

        $this->actingAs($admin)
            ->post(route('admin.seller-applications.approve', ['sellerType' => 'reseller', 'profile' => $profile->id]))
            ->assertSessionHasErrors('application');
        $this->assertDatabaseCount('notifications', 1);

        $this->actingAs($applicant)
            ->get(route('seller.products.index'))
            ->assertOk();
    }

    public function test_admin_can_reject_an_application_without_granting_seller_role(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $applicant = $this->createUserWithRole('buyer');
        $admin = $this->createUserWithRole('admin');
        $profile = FarmerProfile::create($this->profileAttributes('farmer', $applicant));

        $this->actingAs($admin)
            ->post(route('admin.seller-applications.reject', ['sellerType' => 'farmer', 'profile' => $profile->id]), [
                'review_note' => 'Mohon lengkapi informasi toko.',
            ])
            ->assertRedirect(route('admin.seller-applications.index'));

        $this->assertSame('rejected', $profile->fresh()->review_status);
        $this->assertFalse($applicant->fresh()->roles()->where('slug', 'farmer')->exists());
        $notification = $applicant->notifications()->firstOrFail();
        $this->assertSame('Pengajuan Farmer Ditolak', $notification->data['title']);
        $this->assertStringContainsString('Catatan Admin: Mohon lengkapi informasi toko.', $notification->data['message']);
    }

    public function test_farmer_approval_notifies_the_applicant_after_approval(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $applicant = $this->createUserWithRole('buyer');
        $admin = $this->createUserWithRole('admin');
        $profile = FarmerProfile::create($this->profileAttributes('farmer', $applicant));

        $this->actingAs($admin)
            ->post(route('admin.seller-applications.approve', ['sellerType' => 'farmer', 'profile' => $profile->id]))
            ->assertRedirect(route('admin.seller-applications.index'));

        $this->assertSame('approved', $profile->fresh()->review_status);
        $this->assertTrue($applicant->fresh()->roles()->where('slug', 'farmer')->exists());
        $notification = $applicant->notifications()->firstOrFail();
        $this->assertSame('Pengajuan Farmer Disetujui!', $notification->data['title']);
        $this->assertStringContainsString('fitur penjualan dan menambahkan produk', $notification->data['message']);
    }

    public function test_reseller_rejection_notifies_the_applicant_with_the_review_note(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $applicant = $this->createUserWithRole('buyer');
        $admin = $this->createUserWithRole('admin');
        $profile = ResellerProfile::create($this->profileAttributes('reseller', $applicant));

        $this->actingAs($admin)
            ->post(route('admin.seller-applications.reject', ['sellerType' => 'reseller', 'profile' => $profile->id]), [
                'review_note' => 'Mohon lengkapi data toko.',
            ])
            ->assertRedirect(route('admin.seller-applications.index'));

        $this->assertSame('rejected', $profile->fresh()->review_status);
        $this->assertFalse($applicant->fresh()->roles()->where('slug', 'reseller')->exists());
        $notification = $applicant->notifications()->firstOrFail();
        $this->assertSame('Pengajuan Reseller Ditolak', $notification->data['title']);
        $this->assertStringContainsString('Catatan Admin: Mohon lengkapi data toko.', $notification->data['message']);
    }

    public function test_failed_approval_does_not_change_profile_or_create_notification(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $applicant = $this->createUserWithRole('buyer');
        $admin = $this->createUserWithRole('admin');
        $profile = FarmerProfile::create($this->profileAttributes('farmer', $applicant));
        Role::where('slug', 'farmer')->delete();

        $this->actingAs($admin)
            ->post(route('admin.seller-applications.approve', ['sellerType' => 'farmer', 'profile' => $profile->id]))
            ->assertNotFound();

        $this->assertSame('pending', $profile->fresh()->review_status);
        $this->assertSame(0, $applicant->notifications()->count());
    }

    public function test_unapproved_users_cannot_post_products_or_choose_seller_role_during_signup(): void
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $buyer = $this->createUserWithRole('buyer');

        $this->actingAs($buyer)
            ->post(route('seller.products.store'), [
                'seller_type' => 'farmer',
                'seller_name' => 'Kebun Belum Disetujui',
            ])
            ->assertForbidden();

        $this->assertFalse($buyer->fresh()->roles()->whereIn('slug', ['farmer', 'reseller'])->exists());
    }

    private function createUserWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $slug)->firstOrFail());

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationInput(string $sellerType): array
    {
        return [
            'seller_type' => $sellerType,
            'seller_name' => $sellerType === 'farmer' ? 'Kebun Uji' : 'Toko Uji',
            'description' => 'Menyediakan hasil pertanian segar.',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'address' => 'Jalan Kebun 10',
            'operating_days' => ['mon', 'wed', 'fri'],
            'opening_time' => '06:00',
            'closing_time' => '16:00',
            'store_image' => UploadedFile::fake()->image('store.jpg', 320, 240),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function profileAttributes(string $sellerType, User $user): array
    {
        return [
            $sellerType === 'farmer' ? 'farm_name' : 'store_name' => $sellerType === 'farmer' ? 'Kebun Uji' : 'Toko Uji',
            'description' => 'Menyediakan hasil pertanian segar.',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'address' => 'Jalan Kebun 10',
            'operating_days' => ['mon', 'wed', 'fri'],
            'opening_time' => '06:00',
            'closing_time' => '16:00',
            'user_id' => $user->id,
            'review_status' => 'pending',
        ];
    }
}
