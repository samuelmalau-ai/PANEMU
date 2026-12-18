<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'cart_item_id',
        'product_name_snapshot',
        'unit_code_snapshot',
        'unit_price_idr',
        'quantity',
        'line_total_idr',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_idr' => 'integer',
            'quantity' => 'decimal:3',
            'line_total_idr' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockReservation(): HasOne
    {
        return $this->hasOne(StockReservation::class);
    }
}
