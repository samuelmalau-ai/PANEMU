<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_the_password_reset_request_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa password?')
            ->assertSee(route('password.request'));

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa password?')
            ->assertSee('name="email"', false);
    }

    public function test_password_reset_link_is_sent_to_the_registered_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Jika email tersebut terdaftar');
    }

    public function test_guest_can_reset_password_with_a_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        $notification = Notification::sent($user, ResetPassword::class)->first();
        $this->assertNotNull($notification);
        $token = $notification->token;

        $this->get(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))
            ->assertOk()
            ->assertSee('Buat password baru')
            ->assertSee('name="token"', false);

        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NewPanemuPassword123!',
            'password_confirmation' => 'NewPanemuPassword123!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPanemuPassword123!', $user->fresh()->password));
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Password berhasil diperbarui.');
    }
}
