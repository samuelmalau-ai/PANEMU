<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ConversationOfferNotification extends Notification
{
    public function __construct(
        private readonly string $eventType,
        private readonly string $productName,
        private readonly string $actorName,
        private readonly ?string $note = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        [$title, $action] = match ($this->eventType) {
            'submitted' => ['Penawaran Harga Baru', 'mengajukan penawaran'],
            'countered' => ['Counteroffer Baru', 'memberikan harga balasan'],
            'accepted' => ['Penawaran Disepakati', 'menerima penawaran'],
            'rejected' => ['Penawaran Ditolak', 'menolak penawaran'],
            'cancelled' => ['Penawaran Dibatalkan', 'membatalkan penawaran'],
            default => ['Pembaruan Negosiasi', 'memperbarui penawaran'],
        };

        $message = "{$this->actorName} {$action} untuk produk {$this->productName}.";
        if ($this->eventType === 'rejected' && $this->note !== null && $this->note !== '') {
            $message .= " Catatan: {$this->note}";
        }

        return [
            'title' => $title,
            'message' => $message,
        ];
    }
}
