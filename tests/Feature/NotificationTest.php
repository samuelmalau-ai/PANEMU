<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccountVerifiedNotification;
use App\Notifications\SellerApplicationReviewedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_verification_creates_a_real_in_app_notification(): void
    {
        $user = User::factory()->create(['account_verified_at' => null]);

        $user->forceFill(['account_verified_at' => now()])->save();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => AccountVerifiedNotification::class,
        ]);

        $notification = $user->notifications()->firstOrFail();
        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Akun berhasil diverifikasi')
            ->assertSee('Akun PANEMU Anda telah terverifikasi.')
            ->assertSee('Belum dibaca')
            ->assertSee('Tandai semua sudah dibaca')
            ->assertSee('Notifikasi, 1 belum dibaca');

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Sudah dibaca')
            ->assertDontSee('Notifikasi, 1 belum dibaca');
    }

    public function test_notification_center_starts_empty_without_fabricated_notifications(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi');

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_users_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $owner->notify(new AccountVerifiedNotification);
        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($otherUser)
            ->patch(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_users_only_see_their_own_notifications_and_can_mark_all_as_read(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $owner->notify(new AccountVerifiedNotification);
        $otherUser->notify(new SellerApplicationReviewedNotification('reseller', 'approved'));
        $ownerNotification = $owner->notifications()->firstOrFail();

        $this->actingAs($otherUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Akun PANEMU Anda telah terverifikasi.');

        $this->actingAs($owner)
            ->patch(route('notifications.read-all'))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertNotNull($ownerNotification->fresh()->read_at);
        $this->assertSame(0, $owner->unreadNotifications()->count());
        $this->assertNull($otherUser->unreadNotifications()->firstOrFail()->read_at);
    }
}
