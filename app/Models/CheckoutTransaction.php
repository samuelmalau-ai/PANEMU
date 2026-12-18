<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CheckoutTransaction extends Model
{
    public const STATUSES = [
        'awaiting_shipping_confirmation',
        'pending_payment',
        'paid',
        'closed_unpaid',
        'expired',
        'cancelled',
        'reconciliation_required',
    ];

    protected $fillable = [
        'checkout_number',
        'buyer_id',
        'cart_id',
        'source_conversation_offer_id',
        'source_type',
        'status',
        'currency',
        'shipping_address_snapshot',
        'product_subtotal_idr',
        'shipping_total_idr',
        'total_amount_idr',
        'shipping_requested_at',
        'shipping_deadline_at',
        'finalized_at',
        'expires_at',
        'paid_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'product_subtotal_idr' => 'integer',
            'shipping_total_idr' => 'integer',
            'total_amount_idr' => 'integer',
            'shipping_requested_at' => 'datetime',
            'shipping_deadline_at' => 'datetime',
            'finalized_at' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function scopeActiveForUse(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $query) use ($now): void {
            $query->where(function (Builder $query) use ($now): void {
                $query->where('status', 'awaiting_shipping_confirmation')
                    ->where('shipping_deadline_at', '>', $now);
            })->orWhere(function (Builder $query) use ($now): void {
                $query->where('status', 'pending_payment')
                    ->where('expires_at', '>', $now);
            })->orWhere('status', 'reconciliation_required');
        });
    }

    public function isActiveForUse(): bool
    {
        return match ($this->status) {
            'awaiting_shipping_confirmation' => $this->shipping_deadline_at?->isFuture() ?? false,
            'pending_payment' => $this->expires_at?->isFuture() ?? false,
            'reconciliation_required' => true,
            default => false,
        };
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function sourceOffer(): BelongsTo
    {
        return $this->belongsTo(ConversationOffer::class, 'source_conversation_offer_id');
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
