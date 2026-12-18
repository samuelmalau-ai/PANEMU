<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    public const PROVIDER_MIDTRANS_SNAP = 'midtrans_snap';

    public const PROVIDER_MIDTRANS_CORE_QRIS = 'midtrans_core_qris';

    /**
     * Provider Midtrans yang boleh ditangani oleh webhook dan rekonsiliasi.
     */
    public const PROVIDERS = [
        self::PROVIDER_MIDTRANS_SNAP,
        self::PROVIDER_MIDTRANS_CORE_QRIS,
    ];

    protected $fillable = [
        'checkout_transaction_id',
        'provider',
        'provider_order_id',
        'status',
        'amount_idr',
        'currency',
        'snap_token',
        'redirect_url',
        'qr_code_url',
        'provider_transaction_id',
        'payment_type',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function checkoutTransaction(): BelongsTo
    {
        return $this->belongsTo(CheckoutTransaction::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
