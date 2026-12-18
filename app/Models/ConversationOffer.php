<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConversationOffer extends Model
{
    public const STATUSES = [
        'pending',
        'accepted',
        'rejected',
        'countered',
        'cancelled',
        'expired',
    ];

    protected $fillable = [
        'conversation_id',
        'sender_user_id',
        'price_idr',
        'quantity',
        'status',
        'expires_at',
        'responded_at',
        'agreed_product_id',
        'agreed_seller_user_id',
        'agreed_unit_code',
    ];

    protected function casts(): array
    {
        return [
            'price_idr' => 'integer',
            'quantity' => 'decimal:3',
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ConversationOfferHistory::class, 'conversation_offer_id')
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    public function agreedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'agreed_product_id');
    }

    public function agreedSeller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agreed_seller_user_id');
    }
}
