<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ProductReviewedNotification extends Notification
{
    public function __construct(
        private readonly int $productId,
        private readonly string $productName,
        private readonly string $decision,
        private readonly ?string $reason = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        if ($this->decision === 'approved') {
            return [
                'title' => 'Produk Disetujui',
                'message' => "Produk {$this->productName} telah disetujui dan mulai tayang selama 7 hari.",
                'product_id' => $this->productId,
            ];
        }

        return [
            'title' => 'Produk Perlu Diperbaiki',
            'message' => "Produk {$this->productName} ditolak oleh Admin. Alasan: {$this->reason}",
            'product_id' => $this->productId,
        ];
    }
}
