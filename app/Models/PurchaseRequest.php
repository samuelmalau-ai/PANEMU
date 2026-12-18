<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequest extends Model
{
    public const STATUSES = [
        'pending',
        'accepted',
        'rejected',
        'completed',
        'cancelled',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Menunggu Respons',
        'accepted' => 'Diproses',
        'rejected' => 'Ditolak',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'buyer_id',
        'seller_id',
        'status',
        'total_amount_idr',
    ];

    protected function casts(): array
    {
        return [
            'total_amount_idr' => 'integer',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(PurchaseRequestStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function reference(): string
    {
        return 'PNM-REQ-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }
}
