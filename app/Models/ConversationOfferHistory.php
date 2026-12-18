<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationOfferHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'conversation_offer_id',
        'actor_user_id',
        'actor_name',
        'event_type',
        'price_idr',
        'quantity',
        'total_idr',
        'reference_price_idr',
        'note',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'price_idr' => 'integer',
            'quantity' => 'decimal:3',
            'total_idr' => 'decimal:3',
            'reference_price_idr' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(ConversationOffer::class, 'conversation_offer_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
