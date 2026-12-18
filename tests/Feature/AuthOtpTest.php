<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\FarmerProfile;
use App\Models\OtpVerification;
use App\Models\ResellerProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\OtpVerificationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_login_requires_email_otp_before_authentication(): void
    {
        $this->seed(RoleSeeder::class);
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'account_verified_at' => now(),
        ]);
        $user->roles()->attach(Role::query()->where('slug', 'buyer')->value('id'));

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('otp.challenge'));
        $this->assertGuest();
        Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail) => $mail->hasTo($user->email));

        $code = Mail::sent(OtpCodeMail::class)->first()->code;
        $this->post(route('otp.verify'), ['code' => $code])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(
            OtpVerification::where('user_id', $user->id)->firstOrFail()->verified_at
        );

        try {
            app(OtpVerificationService::class)->verify($user, 'login', 'email', $code);
            $this->fail('A used login OTP must not be accepted again.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Kode OTP sudah pernah digunakan. Minta kode baru.',
                $exception->errors()['code'][0],
            );
        }
    }

    public function test_admin_password_login_redirects_to_the_admin_dashboard_after_otp(): void
    {
        $this->seed(RoleSeeder::class);
        Mail::fake();

        $admin = User::factory()->create([
            'email_verified_at' => now(),
            'account_verified_at' => now(),
        ]);
        $admin->roles()->attach(Role::query()->where('slug', 'admin')->value('id'));

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('otp.challenge'));

        $code = Mail::sent(OtpCodeMail::class)->first()->code;
        $this->post(route('otp.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_approved_farmer_and_reseller_password_logins_redirect_to_the_marketplace_after_otp(): void
    {
        $this->seed(RoleSeeder::class);
        Mail::fake();

        foreach (['farmer', 'reseller'] as $sellerType) {
            $user = User::factory()->create([
                'email_verified_at' => now(),
                'account_verified_at' => now(),
            ]);
            $user->roles()->attach(Role::query()->where('slug', $sellerType)->value('id'));

            if ($sellerType === 'farmer') {
                FarmerProfile::create([
                    'user_id' => $user->id,
                    'farm_name' => 'Kebun Uji',
                    'phone' => '081234567890',
                    'province' => 'Jawa Barat',
                    'city' => 'Bandung',
                    'review_status' => 'approved',
                ]);
            } else {
                ResellerProfile::create([
                    'user_id' => $user->id,
                    'store_name' => 'Toko Uji',
                    'phone' => '081234567890',
                    'province' => 'Jawa Barat',
                    'city' => 'Bandung',
                    'review_status' => 'approved',
                ]);
            }

            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route('otp.challenge'));

            $code = Mail::sent(OtpCodeMail::class)->last()->code;
            $this->post(route('otp.verify'), ['code' => $code])
                ->assertRedirect(route('home'));

            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }

    public function test_pending_seller_applicant_password_login_redirects_to_the_marketplace_after_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'account_verified_at' => now(),
        ]);
        FarmerProfile::create([
            'user_id' => $user->id,
            'farm_name' => 'Kebun Menunggu',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'pending',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('otp.challenge'));

        $code = Mail::sent(OtpCodeMail::class)->first()->code;
        $this->post(route('otp.verify'), ['code' => $code])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->roles()->where('slug', 'farmer')->exists());
    }

    public function test_invalid_otp_attempts_are_counted_and_code_is_not_stored_as_plaintext(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'account_verified_at' => now(),
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('otp.challenge'));

        $verification = OtpVerification::where('user_id', $user->id)->firstOrFail();
        $code = Mail::sent(OtpCodeMail::class)->first()->code;
        $wrongCode = $code === '999999' ? '888888' : '999999';

        $this->post(route('otp.verify'), ['code' => $wrongCode])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, $verification->fresh()->attempts);
        $this->assertNotSame($code, $verification->fresh()->code_hash);

        $this->post(route('otp.verify'), ['code' => $code])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_routes_an_unverified_account_to_registration_otp_without_authenticating(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => null,
            'account_verified_at' => null,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('otp.challenge'))
            ->assertSessionHas('panemu.pending_otp_purpose', 'registration');

        $this->assertGuest();
        Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail) => $mail->hasTo($user->email)
            && $mail->purpose === 'registration');
        $this->assertDatabaseHas('otp_verifications', [
            'user_id' => $user->id,
            'purpose' => 'registration',
        ]);
        $this->assertDatabaseMissing('otp_verifications', [
            'user_id' => $user->id,
            'purpose' => 'login',
        ]);
        $this->assertNull($user->fresh()->account_verified_at);
    }

    public function test_new_registration_can_resume_a_pending_account_and_only_the_latest_otp_works(): void
    {
        $this->seed(RoleSeeder::class);
        Mail::fake();

        $registration = [
            'name' => 'Budi Awal',
            'email' => 'pending@example.test',
            'phone' => null,
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ];

        $this->post(route('register.store'), $registration)
            ->assertRedirect(route('otp.challenge'));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $user = User::query()->where('email', $registration['email'])->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->account_verified_at);

        $oldCode = Mail::sent(OtpCodeMail::class)->first()->code;
        $this->travel(61)->seconds();

        $registration['name'] = 'Budi Diperbarui';
        $registration['phone'] = '+6281234567890';
        $registration['password'] = 'AnotherPass123!';
        $registration['password_confirmation'] = 'AnotherPass123!';

        $this->post(route('register.store'), $registration)
            ->assertRedirect(route('otp.challenge'));

        $user->refresh();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Budi Diperbarui', $user->name);
        $this->assertSame('+6281234567890', $user->phone);
        $this->assertTrue(Hash::check('AnotherPass123!', $user->password));
        $this->assertNull($user->account_verified_at);

        $newCode = Mail::sent(OtpCodeMail::class)->last()->code;
        $this->post(route('otp.verify'), ['code' => $oldCode])
            ->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->account_verified_at);

        $this->post(route('otp.verify'), ['code' => $newCode])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($user->fresh()->account_verified_at);
        $this->assertSame(2, OtpVerification::where('user_id', $user->id)->count());
    }

    public function test_registration_of_an_active_email_is_rejected_with_a_login_path(): void
    {
        $this->seed(RoleSeeder::class);
        Mail::fake();

        User::factory()->create([
            'email' => 'active@example.test',
            'email_verified_at' => now(),
            'account_verified_at' => now(),
        ]);

        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Nama Baru',
            'email' => 'active@example.test',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        Mail::assertNothingSent();
        $this->get(route('register'))->assertSee(route('login'));
    }

    public function test_expired_registration_otp_is_rejected(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
            'account_verified_at' => null,
        ]);
        OtpVerification::query()->create([
            'user_id' => $user->id,
            'purpose' => 'registration',
            'channel' => 'email',
            'destination' => $user->email,
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->subMinute(),
            'attempts' => 0,
            'last_sent_at' => now()->subMinutes(6),
        ]);

        $this->withSession([
            'panemu.pending_otp_user_id' => $user->id,
            'panemu.pending_otp_purpose' => 'registration',
            'panemu.pending_otp_channel' => 'email',
        ])->post(route('otp.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertNull($user->fresh()->account_verified_at);
    }

    public function test_registration_otp_stops_after_five_incorrect_attempts(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email_verified_at' => null,
            'account_verified_at' => null,
        ]);
        $this->from(route('otp.challenge'))->withSession([
            'panemu.pending_otp_user_id' => $user->id,
            'panemu.pending_otp_purpose' => 'registration',
            'panemu.pending_otp_channel' => 'email',
        ])->post(route('otp.resend'), ['channel' => 'email'])
            ->assertRedirect(route('otp.challenge'));

        $wrongCode = '999999';
        $sentCode = Mail::sent(OtpCodeMail::class)->first()->code;
        if ($sentCode === $wrongCode) {
            $wrongCode = '888888';
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('otp.verify'), ['code' => $wrongCode])
                ->assertSessionHasErrors('code');
        }

        $this->post(route('otp.verify'), ['code' => $wrongCode])
            ->assertSessionHasErrors('code');

        $this->assertSame(
            5,
            OtpVerification::where('user_id', $user->id)->firstOrFail()->attempts,
        );
        $this->assertNull($user->fresh()->account_verified_at);
    }

    public function test_email_otp_is_not_sent_when_the_mailer_can_write_messages_to_logs(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
            'account_verified_at' => null,
        ]);

        foreach (['log', 'failover'] as $mailer) {
            config(['mail.default' => $mailer]);

            $this->from(route('otp.challenge'))->withSession([
                'panemu.pending_otp_user_id' => $user->id,
                'panemu.pending_otp_purpose' => 'registration',
                'panemu.pending_otp_channel' => 'email',
            ])->post(route('otp.resend'), ['channel' => 'email'])
                ->assertRedirect(route('otp.challenge'))
                ->assertSessionHasErrors('channel');
        }

        $this->assertDatabaseMissing('otp_verifications', [
            'user_id' => $user->id,
            'channel' => 'email',
        ]);
    }

    public function test_registration_otp_can_be_sent_and_verified_via_whatsapp(): void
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
                'messages' => [['id' => 'wamid.test']],
            ]),
        ]);

        $user = User::factory()->create([
            'phone' => '+6281234567890',
            'email_verified_at' => null,
            'phone_verified_at' => null,
            'account_verified_at' => null,
        ]);

        $this->from(route('otp.challenge'))->withSession([
            'panemu.pending_otp_user_id' => $user->id,
            'panemu.pending_otp_purpose' => 'registration',
            'panemu.pending_otp_channel' => 'email',
        ])->post(route('otp.resend'), [
            'channel' => 'whatsapp',
        ])->assertRedirect(route('otp.challenge'));

        $verification = OtpVerification::where('user_id', $user->id)
            ->where('channel', 'whatsapp')
            ->firstOrFail();

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v27.0/1234567890/messages'
            && $request['to'] === '6281234567890'
            && $request['template']['components'][0]['parameters'][0]['text'] !== '');

        $sentRequest = Http::recorded()->first()[0];
        $code = $sentRequest['template']['components'][0]['parameters'][0]['text'];

        $this->post(route('otp.verify'), ['code' => $code])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertNotNull($user->fresh()->account_verified_at);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNotNull($verification->fresh()->verified_at);
    }

    public function test_otp_page_shows_whatsapp_as_unavailable_until_provider_configuration_is_complete(): void
    {
        $user = User::factory()->create(['phone' => '+6281234567890']);

        $this->withSession([
            'panemu.pending_otp_user_id' => $user->id,
            'panemu.pending_otp_purpose' => 'registration',
            'panemu.pending_otp_channel' => 'email',
        ])->get(route('otp.challenge'))
            ->assertOk()
            ->assertSee('Email OTP')
            ->assertSee('WhatsApp OTP')
            ->assertSee('Belum dikonfigurasi atau nomor belum terverifikasi.');
    }

    public function test_login_cannot_send_whatsapp_otp_to_an_unverified_phone(): void
    {
        config([
            'services.whatsapp.access_token' => 'test-access-token',
            'services.whatsapp.phone_number_id' => '1234567890',
            'services.whatsapp.api_version' => 'v27.0',
            'services.whatsapp.otp_template' => 'panemu_otp',
            'services.whatsapp.otp_template_language' => 'id',
        ]);
        Http::fake();
        Mail::fake();

        $user = User::factory()->create([
            'phone' => '+6281234567890',
            'email_verified_at' => now(),
            'phone_verified_at' => null,
            'account_verified_at' => now(),
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('otp.challenge'));

        $this->post(route('otp.resend'), [
            'channel' => 'whatsapp',
        ])->assertSessionHasErrors('channel');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('otp_verifications', [
            'user_id' => $user->id,
            'channel' => 'whatsapp',
        ]);
    }

    public function test_whatsapp_api_failure_does_not_leave_an_otp_that_was_not_sent(): void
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
                'error' => ['message' => 'Template rejected'],
            ], 400),
        ]);

        $user = User::factory()->create([
            'phone' => '+6281234567890',
            'email_verified_at' => null,
            'phone_verified_at' => null,
            'account_verified_at' => null,
        ]);

        $this->from(route('otp.challenge'))->withSession([
            'panemu.pending_otp_user_id' => $user->id,
            'panemu.pending_otp_purpose' => 'registration',
            'panemu.pending_otp_channel' => 'email',
        ])->post(route('otp.resend'), [
            'channel' => 'whatsapp',
        ])->assertRedirect(route('otp.challenge'))
            ->assertSessionHasErrors('channel');

        $this->assertDatabaseMissing('otp_verifications', [
            'user_id' => $user->id,
            'channel' => 'whatsapp',
        ]);
    }
}
