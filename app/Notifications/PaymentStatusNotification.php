<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class PaymentStatusNotification extends Notification
{
    public function __construct(
        private readonly int $checkoutId,
        private readonly string $checkoutNumber,
        private readonly string $outcome,
        private readonly string $title,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'checkout_id' => $this->checkoutId,
            'checkout_number' => $this->checkoutNumber,
            'payment_outcome' => $this->outcome,
        ];
    }
}