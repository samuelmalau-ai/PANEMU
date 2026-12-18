<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AccountVerifiedNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Akun berhasil diverifikasi',
            'message' => 'Akun PANEMU Anda telah terverifikasi.',
        ];
    }
}
