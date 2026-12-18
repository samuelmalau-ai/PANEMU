<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\OtpVerification;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_and_update_basic_profile_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Nadia Test',
            'email' => 'nadia@example.test',
            'phone' => '+6281234567890',
        ]);
        UserProfile::create([
            'user_id' => $user->id,
            'address' => 'Jalan Kebun 1',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Nadia Test')
            ->assertSee('Jalan Kebun 1');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nadia Malau',
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => 'Jalan Kebun 2',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $this->assertSame('Nadia Malau', $user->fresh()->name);
        $this->assertSame('nadia@example.test', $user->fresh()->email);
        $this->assertSame('Jalan Kebun 2', $user->fresh()->profile->address);
    }

    public function test_email_change_is_not_applied_until_new_email_otp_is_verified(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'old@example.test',
            'email_verified_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), $this->profileInput($user, [
                'email' => 'new@example.test',
            ]))
            ->assertRedirect(route('profile.contact.challenge'));

        $this->assertSame('old@example.test', $user->fresh()->email);
        Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail) => $mail->hasTo('new@example.test'));

        $verification = OtpVerification::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'profile_contact')
            ->where('channel', 'email')
            ->firstOrFail();
        $code = Mail::sent(OtpCodeMail::class)->first()->code;

        $this->post(route('profile.contact.verify'), ['code' => $code])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $this->assertSame('new@example.test', $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($verification->fresh()->verified_at);
    }

    public function test_phone_change_is_not_applied_until_new_whatsapp_otp_is_verified(): void
    {
        config([
            'services.whatsapp.access_token' => 'test-access-token',
            'services.whatsapp.phone_number_id' => '1234567890',
            'services.whatsapp.api_version' => 'v27.0',
            'services.whatsapp.otp_template' => 'panemu_otp',
            'services.whatsapp.otp_template_language' => 'id',
        ]);
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.profile-test']],
            ]),
        ]);
        $user = User::factory()->create([
            'phone' => '+6281234567890',
            'phone_verified_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), $this->profileInput($user, [
                'phone' => '+6281234567891',
            ]))
            ->assertRedirect(route('profile.contact.challenge'));

        $this->assertSame('+6281234567890', $user->fresh()->phone);
        $this->assertDatabaseHas('otp_verifications', [
            'user_id' => $user->id,
            'purpose' => 'profile_contact',
            'channel' => 'whatsapp',
            'destination' => '+6281234567891',
        ]);

        $verification = OtpVerification::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'profile_contact')
            ->where('channel', 'whatsapp')
            ->firstOrFail();
        $code = Http::recorded()->first()[0]->data()['template']['components'][0]['parameters'][0]['text'];

        $this->post(route('profile.contact.verify'), ['code' => $code])
            ->assertRedirect(route('profile.show'));

        $this->assertSame('+6281234567891', $user->fresh()->phone);
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertNotNull($verification->fresh()->verified_at);
    }

    public function test_user_cannot_change_email_and_phone_in_the_same_request(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'old@example.test',
            'phone' => '+6281234567890',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), $this->profileInput($user, [
                'email' => 'new@example.test',
                'phone' => '+6281234567891',
            ]))
            ->assertSessionHasErrors('email');

        $this->assertSame('old@example.test', $user->fresh()->email);
        $this->assertSame('+6281234567890', $user->fresh()->phone);
        Mail::assertNothingSent();
    }

    public function test_guest_cannot_access_profile(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    public function test_farmer_can_add_buyer_role_without_losing_existing_role(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', 'farmer')->value('id'));

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Petani')
            ->assertSee('Tambah role Pembeli');

        $this->actingAs($user)
            ->post(route('profile.roles.buyer.store'))
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $this->assertTrue($user->fresh()->roles()->where('slug', 'farmer')->exists());
        $this->assertTrue($user->fresh()->roles()->where('slug', 'buyer')->exists());

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function profileInput(User $user, array $overrides = []): array
    {
        return array_replace([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => 'Jalan Kebun',
        ], $overrides);
    }
}
