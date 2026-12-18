<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'payment_id',
        'event_fingerprint',
        'provider_transaction_id',
        'transaction_status',
        'fraud_status',
        'payment_type',
        'gross_amount_idr',
        'provider_transaction_at',
        'safe_details',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount_idr' => 'integer',
            'provider_transaction_at' => 'datetime',
            'safe_details' => 'array',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
