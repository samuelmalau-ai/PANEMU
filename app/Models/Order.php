<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'awaiting_shipping_confirmation',
        'awaiting_payment',
        'paid',
        'processing',
        'shipped',
        'delivered',
        'cancelled',
        'payment_review',
    ];

    protected $fillable = [
        'checkout_transaction_id',
        'seller_user_id',
        'seller_name_snapshot',
        'seller_type_snapshot',
        'status',
        'shipping_status',
        'shipping_method',
        'shipping_fee_idr',
        'estimated_delivery',
        'shipping_confirmation_note',
        'product_subtotal_idr',
        'total_amount_idr',
        'shipping_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'shipping_fee_idr' => 'integer',
            'product_subtotal_idr' => 'integer',
            'total_amount_idr' => 'integer',
            'shipping_confirmed_at' => 'datetime',
        ];
    }

    public function checkoutTransaction(): BelongsTo
    {
        return $this->belongsTo(CheckoutTransaction::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }
}
