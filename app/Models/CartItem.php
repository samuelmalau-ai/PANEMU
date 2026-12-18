<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id',
        'product_id',
        'active_checkout_transaction_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function activeCheckout(): BelongsTo
    {
        return $this->belongsTo(CheckoutTransaction::class, 'active_checkout_transaction_id');
    }

    public function isLockedByActiveCheckout(): bool
    {
        if ($this->active_checkout_transaction_id === null) {
            return false;
        }

        $checkout = $this->activeCheckout;

        return $checkout === null || $checkout->isActiveForUse();
    }
}
