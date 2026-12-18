<?php

namespace Tests\Feature;

use App\Models\FarmerProfile;
use App\Models\ResellerProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerStoreProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_seller_can_open_store_profile_and_sees_the_active_sidebar_link(): void
    {
        $this->seed(RoleSeeder::class);
        $seller = $this->createSeller('farmer');
        $profile = $this->createProfile('farmer', $seller);

        $response = $this->actingAs($seller)->get(route('seller.store-profile.edit'));

        $response->assertOk()
            ->assertSee('Profil Toko')
            ->assertSee('Kebun Contoh')
            ->assertSee('Aktif')
            ->assertSee('Kelola identitas dan informasi toko penjualan Anda.')
            ->assertSee('Jawa Barat')
            ->assertSee('data-panel-nav="store-profile"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Poktan Tunas Jaya')
            ->assertSee('name="store_image"', false);

        $this->assertSame('approved', $profile->fresh()->review_status);
        $this->assertSame(1, substr_count($response->getContent(), 'data-panel-nav="store-profile"'));
    }

    public function test_farmer_can_update_supported_store_details_without_changing_approval_or_roles(): void
    {
        $this->seed(RoleSeeder::class);
        Storage::fake('public');
        $seller = $this->createSeller('farmer');
        $profile = $this->createProfile('farmer', $seller, [
            'profile_image_path' => 'seller-stores/old-logo.jpg',
        ]);
        Storage::disk('public')->put($profile->profile_image_path, 'old image');
        $input = $this->validInput('farmer');
        $input['store_image'] = UploadedFile::fake()->image('logo.jpg');
        $input['store_status'] = 'holiday';
        $input['holiday_note'] = 'Toko libur sampai panen selesai.';

        $this->actingAs($seller)
            ->put(route('seller.store-profile.update'), $input)
            ->assertRedirect(route('seller.store-profile.edit', ['seller_type' => 'farmer']))
            ->assertSessionHas('status', 'Profil toko berhasil diperbarui.');

        $profile->refresh();
        $this->assertSame('Kebun Segar', $profile->farm_name);
        $this->assertSame('Deskripsi yang diperbarui.', $profile->description);
        $this->assertSame('Tangerang', $profile->city);
        $this->assertSame(['mon', 'thu'], $profile->operating_days);
        $this->assertSame('06:30', substr((string) $profile->opening_time, 0, 5));
        $this->assertSame('16:30', substr((string) $profile->closing_time, 0, 5));
        $this->assertSame('holiday', $profile->store_status);
        $this->assertSame('Toko libur sampai panen selesai.', $profile->holiday_note);
        $this->assertSame('081234567890', $profile->phone);
        $this->assertSame('kontak@example.test', $profile->contact_email);
        $this->assertSame('approved', $profile->review_status);
        $this->assertNotSame('seller-stores/old-logo.jpg', $profile->profile_image_path);
        Storage::disk('public')->assertExists($profile->profile_image_path);
        Storage::disk('public')->assertMissing('seller-stores/old-logo.jpg');
        $this->assertTrue($seller->fresh()->roles()->where('slug', 'farmer')->exists());
    }

    public function test_buyer_cannot_access_seller_store_profile(): void
    {
        $this->seed(RoleSeeder::class);
        $buyer = User::factory()->create();
        $buyer->roles()->attach(Role::where('slug', 'buyer')->firstOrFail());

        $this->actingAs($buyer)
            ->get(route('seller.store-profile.edit'))
            ->assertForbidden();

        $this->actingAs($buyer)
            ->put(route('seller.store-profile.update'), $this->validInput('farmer'))
            ->assertForbidden();
    }

    public function test_seller_role_without_approved_profile_cannot_open_or_create_store_profile(): void
    {
        $this->seed(RoleSeeder::class);
        $seller = $this->createSeller('farmer');
        $profile = $this->createProfile('farmer', $seller, ['review_status' => 'pending']);

        $this->actingAs($seller)
            ->get(route('seller.store-profile.edit'))
            ->assertForbidden();

        $this->actingAs($seller)
            ->put(route('seller.store-profile.update'), $this->validInput('farmer'))
            ->assertForbidden();

        $this->assertSame('Kebun Contoh', $profile->fresh()->farm_name);
        $this->assertSame('pending', $profile->fresh()->review_status);
        $this->assertTrue($seller->fresh()->roles()->where('slug', 'farmer')->exists());
    }

    public function test_seller_role_without_an_approved_profile_cannot_create_a_store_profile(): void
    {
        $this->seed(RoleSeeder::class);
        $seller = $this->createSeller('farmer');

        $this->actingAs($seller)
            ->put(route('seller.store-profile.update'), $this->validInput('farmer'))
            ->assertForbidden();

        $this->assertDatabaseMissing('farmer_profiles', ['user_id' => $seller->id]);
    }

    public function test_multi_role_seller_can_choose_which_owned_store_profile_to_edit(): void
    {
        $this->seed(RoleSeeder::class);
        $seller = $this->createSeller('farmer', 'reseller');
        $farmerProfile = $this->createProfile('farmer', $seller);
        $resellerProfile = $this->createProfile('reseller', $seller);

        $this->actingAs($seller)
            ->get(route('seller.store-profile.edit', ['seller_type' => 'reseller']))
            ->assertOk()
            ->assertSee('Toko Contoh')
            ->assertSee('name="seller_type" value="reseller"', false);

        $input = $this->validInput('reseller');
        $this->actingAs($seller)
            ->put(route('seller.store-profile.update'), $input)
            ->assertRedirect(route('seller.store-profile.edit', ['seller_type' => 'reseller']));

        $this->assertSame('Kebun Contoh', $farmerProfile->fresh()->farm_name);
        $this->assertSame('Toko Segar', $resellerProfile->fresh()->store_name);
    }

    public function test_email_contact_change_is_saved_only_after_seller_contact_otp_verification(): void
    {
        Mail::fake();
        $this->seed(RoleSeeder::class);
        $seller = $this->createSeller('farmer');
        $profile = $this->createProfile('farmer', $seller);

        $this->actingAs($seller)
            ->get(route('seller.store-profile.contact.edit', [
                'seller_type' => 'farmer',
                'channel' => 'email',
            ]))
            ->assertOk()
            ->assertSee('Ubah email bisnis')
            ->assertSee('Kontak lama tetap aktif sampai kontak baru terverifikasi.');

        $this->actingAs($seller)
            ->post(route('seller.store-profile.contact.request'), [
                'seller_type' => 'farmer',
                'channel' => 'email',
                'destination' => 'baru@example.test',
            ])
            ->assertRedirect(route('seller.store-profile.contact.challenge'));

        $this->assertSame('kontak@example.test', $profile->fresh()->contact_email);
        $this->assertSame($seller->email, $seller->fresh()->email);
        Mail::assertSent(\App\Mail\OtpCodeMail::class, fn (\App\Mail\OtpCodeMail $mail) => $mail->hasTo('baru@example.test'));

        $verification = \App\Models\OtpVerification::query()
            ->where('user_id', $seller->id)
            ->where('purpose', 'seller_contact')
            ->where('channel', 'email')
            ->firstOrFail();
        $code = Mail::sent(\App\Mail\OtpCodeMail::class)->first()->code;

        $this->post(route('seller.store-profile.contact.verify'), ['code' => $code])
            ->assertRedirect(route('seller.store-profile.edit', ['seller_type' => 'farmer']));

        $this->assertSame('baru@example.test', $profile->fresh()->contact_email);
        $this->assertSame($seller->email, $seller->fresh()->email);
        $this->assertNotNull($verification->fresh()->verified_at);
    }

    public function test_whatsapp_contact_change_uses_otp_and_does_not_change_account_phone(): void
    {
        config([
            'services.whatsapp.access_token' => 'test-access-token',
            'services.whatsapp.phone_number_id' => '1234567890',
            'services.whatsapp.api_version' => 'v27.0',
            'services.whatsapp.otp_template' => 'panemu_otp',
            'services.whatsapp.otp_template_language' => 'id',
        ]);
        \Illuminate\Support\Facades\Http::fake([
            'graph.facebook.com/*' => \Illuminate\Support\Facades\Http::response([
                'messages' => [['id' => 'wamid.seller-contact-test']],
            ]),
        ]);
        $this->seed(RoleSeeder::class);
        $seller = $this->createSeller('reseller');
        $seller->forceFill(['phone' => '+6281234567890'])->save();
        $profile = $this->createProfile('reseller', $seller);

        $this->actingAs($seller)
            ->post(route('seller.store-profile.contact.request'), [
                'seller_type' => 'reseller',
                'channel' => 'whatsapp',
                'destination' => '+6281234567891',
            ])
            ->assertRedirect(route('seller.store-profile.contact.challenge'));

        $this->assertSame('081234567890', $profile->fresh()->phone);
        $this->assertSame('+6281234567890', $seller->fresh()->phone);
        $verification = \App\Models\OtpVerification::query()
            ->where('user_id', $seller->id)
            ->where('purpose', 'seller_contact')
            ->where('channel', 'whatsapp')
            ->firstOrFail();
        $code = \Illuminate\Support\Facades\Http::recorded()->first()[0]->data()['template']['components'][0]['parameters'][0]['text'];

        $this->post(route('seller.store-profile.contact.verify'), ['code' => $code])
            ->assertRedirect(route('seller.store-profile.edit', ['seller_type' => 'reseller']));

        $this->assertSame('+6281234567891', $profile->fresh()->phone);
        $this->assertSame('+6281234567890', $seller->fresh()->phone);
        $this->assertNotNull($verification->fresh()->verified_at);
    }

    private function createSeller(string ...$slugs): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::whereIn('slug', $slugs)->get());

        return $user;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createProfile(string $sellerType, User $user, array $overrides = []): FarmerProfile|ResellerProfile
    {
        $attributes = [
            'user_id' => $user->id,
            $sellerType === 'farmer' ? 'farm_name' : 'store_name' => $sellerType === 'farmer' ? 'Kebun Contoh' : 'Toko Contoh',
            'description' => 'Profil toko awal.',
            'phone' => '081234567890',
            'contact_email' => 'kontak@example.test',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'address' => 'Jalan Kebun 1',
            'operating_days' => ['mon', 'wed'],
            'opening_time' => '06:00',
            'closing_time' => '16:00',
            'review_status' => 'approved',
        ];
        $attributes = array_merge($attributes, $overrides);

        return $sellerType === 'farmer'
            ? FarmerProfile::create($attributes)
            : ResellerProfile::create($attributes);
    }

    /**
     * @return array<string, mixed>
     */
    private function validInput(string $sellerType): array
    {
        return [
            'seller_type' => $sellerType,
            'store_name' => $sellerType === 'farmer' ? 'Kebun Segar' : 'Toko Segar',
            'description' => 'Deskripsi yang diperbarui.',
            'phone' => '+62 812-3456-7890',
            'contact_email' => 'bisnis@example.test',
            'province' => 'Banten',
            'city' => 'Tangerang',
            'district' => 'Cipondoh',
            'village' => 'Poris',
            'address' => 'Jalan Panen 22',
            'operating_days' => ['mon', 'thu'],
            'opening_time' => '06:30',
            'closing_time' => '16:30',
            'store_status' => 'active',
            'holiday_note' => null,
        ];
    }
}
