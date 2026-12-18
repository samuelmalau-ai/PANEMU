<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SellerApplicationReviewedNotification extends Notification
{
    public function __construct(
        private readonly string $sellerType,
        private readonly string $decision,
        private readonly ?string $reviewNote = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $sellerName = $this->sellerType === 'farmer' ? 'Farmer' : 'Reseller';

        if ($this->decision === 'approved') {
            $message = $this->sellerType === 'farmer'
                ? 'Selamat! Pengajuan Anda sebagai Farmer telah disetujui oleh Admin PANEMU. Sekarang Anda sudah dapat menggunakan fitur penjualan dan menambahkan produk.'
                : 'Selamat! Pengajuan Anda sebagai Reseller telah disetujui. Sekarang Anda dapat menggunakan fitur yang tersedia untuk Reseller.';

            return [
                'title' => "Pengajuan {$sellerName} Disetujui!",
                'message' => $message,
            ];
        }

        $message = "Pengajuan Anda sebagai {$sellerName} belum disetujui oleh Admin PANEMU.";
        if ($this->reviewNote !== null && $this->reviewNote !== '') {
            $message .= " Catatan Admin: {$this->reviewNote}";
        }

        return [
            'title' => "Pengajuan {$sellerName} Ditolak",
            'message' => $message,
        ];
    }
}
