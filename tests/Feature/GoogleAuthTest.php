<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_login_verifies_and_authenticates_the_matching_email_account_without_app_otp(): void
    {
        $this->seed(RoleSeeder::class);
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
        ]);
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => null,
            'account_verified_at' => null,
        ]);
        $user->roles()->attach(Role::query()->where('slug', 'buyer')->value('id'));
        $googleUser = GoogleUser::fake([
            'id' => 'google-account-123',
            'email' => $user->email,
            'verified_email' => true,
            'email_verified' => true,
        ]);
        $this->mockGoogleUser($googleUser);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => 'google-account-123',
        ]);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($user->fresh()->account_verified_at);
        Mail::assertNothingSent();
    }

    public function test_google_login_redirects_an_administrator_to_the_admin_dashboard(): void
    {
        $this->seed(RoleSeeder::class);
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
        ]);

        $admin = User::factory()->create([
            'email_verified_at' => now(),
            'account_verified_at' => now(),
        ]);
        $admin->roles()->attach(Role::query()->where('slug', 'admin')->value('id'));
        $this->mockGoogleUser(GoogleUser::fake([
            'id' => 'admin-google-account',
            'email' => $admin->email,
            'verified_email' => true,
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin->fresh());
    }

    public function test_new_google_account_must_select_a_role_before_authentication(): void
    {
        $this->seed(RoleSeeder::class);
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
        ]);
        $googleUser = GoogleUser::fake([
            'id' => 'new-google-account',
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'verified_email' => true,
            'email_verified' => true,
        ]);
        $this->mockGoogleUser($googleUser);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('auth.google.role-selection'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'budi@example.test']);

        $this->get(route('auth.google.role-selection'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('budi@example.test')
            ->assertSee('Pilih satu role awal');
    }

    public function test_new_google_account_can_choose_buyer_and_keep_the_selected_role(): void
    {
        $this->seed(RoleSeeder::class);
        $this->beginGoogleSignIn('buyer@example.test', 'buyer-google-account');

        $this->post(route('auth.google.role-selection.store'), ['role' => 'buyer'])
            ->assertRedirect(route('home'));

        $user = User::query()->where('email', 'buyer@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->roles()->where('slug', 'buyer')->exists());
        $this->assertSame('buyer-google-account', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->account_verified_at);
    }

    public function test_new_google_account_choosing_farmer_is_sent_to_application_without_seller_role(): void
    {
        $this->seed(RoleSeeder::class);
        $this->beginGoogleSignIn('farmer@example.test', 'farmer-google-account');

        $this->post(route('auth.google.role-selection.store'), ['role' => 'farmer'])
            ->assertRedirect(route('seller.application.create', ['seller_type' => 'farmer']));

        $user = User::query()->where('email', 'farmer@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->roles()->exists());

        $this->get(route('seller.application.create', ['seller_type' => 'farmer']))
            ->assertOk()
            ->assertSee('name="seller_type" value="farmer"', false);
    }

    public function test_google_login_for_existing_farmer_skips_role_selection_and_preserves_roles(): void
    {
        $this->seed(RoleSeeder::class);
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
        ]);
        $user = User::factory()->create([
            'google_id' => 'existing-farmer-google-account',
        ]);
        $user->roles()->attach(Role::query()->where('slug', 'farmer')->value('id'));
        $googleUser = GoogleUser::fake([
            'id' => 'existing-farmer-google-account',
            'email' => $user->email,
            'verified_email' => true,
            'email_verified' => true,
        ]);
        $this->mockGoogleUser($googleUser);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->roles()->where('slug', 'farmer')->exists());
        $this->assertFalse($user->fresh()->roles()->where('slug', 'buyer')->exists());
    }

    public function test_role_selection_rejects_unavailable_role_values(): void
    {
        $this->seed(RoleSeeder::class);
        $this->beginGoogleSignIn('invalid-role@example.test', 'invalid-role-google-account');

        $this->post(route('auth.google.role-selection.store'), ['role' => 'admin'])
            ->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'invalid-role@example.test']);
    }

    public function test_google_login_is_not_started_until_oauth_credentials_are_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    private function beginGoogleSignIn(string $email, string $googleId): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
        ]);
        $this->mockGoogleUser(GoogleUser::fake([
            'id' => $googleId,
            'name' => 'PANEMU Test',
            'email' => $email,
            'verified_email' => true,
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('auth.google.role-selection'));
    }

    private function mockGoogleUser(GoogleUser $googleUser): void
    {
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }
}
