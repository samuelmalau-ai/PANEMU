<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const UNIT_CODES = [
        'kg',
        'g',
        'ton',
        'pcs',
        'ikat',
        'karung',
        'dus',
    ];

    public const STATUSES = [
        'draft',
        'pending_review',
        'published',
        'rejected',
        'suspended',
        'archived',
    ];

    protected $fillable = [
        'farmer_profile_id',
        'category_id',
        'name',
        'description',
        'unit_code',
        'price_idr',
        'stock_quantity',
        'minimum_purchase_quantity',
        'status',
        'published_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'price_idr' => 'integer',
            'stock_quantity' => 'decimal:3',
            'minimum_purchase_quantity' => 'decimal:3',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function farmerProfile(): BelongsTo
    {
        return $this->belongsTo(FarmerProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function listingHistory(): HasMany
    {
        return $this->hasMany(ProductListingHistory::class)->orderByDesc('published_at');
    }
}
