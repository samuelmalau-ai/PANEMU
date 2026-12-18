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
        'published',
        'suspended',
        'archived',
    ];

    public const MODERATION_STATUSES = [
        'pending_review',
        'approved',
        'rejected',
    ];

    protected $fillable = [
        'farmer_profile_id',
        'reseller_profile_id',
        'category_id',
        'name',
        'description',
        'unit_code',
        'price_idr',
        'wholesale_price_idr',
        'stock_quantity',
        'minimum_purchase_quantity',
        'wholesale_minimum_quantity',
        'status',
        'moderation_status',
        'published_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'price_idr' => 'integer',
            'wholesale_price_idr' => 'integer',
            'stock_quantity' => 'decimal:3',
            'minimum_purchase_quantity' => 'decimal:3',
            'wholesale_minimum_quantity' => 'decimal:3',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function farmerProfile(): BelongsTo
    {
        return $this->belongsTo(FarmerProfile::class);
    }

    public function resellerProfile(): BelongsTo
    {
        return $this->belongsTo(ResellerProfile::class);
    }

    public function sellerName(): string
    {
        return $this->farmerProfile?->farm_name
            ?? $this->resellerProfile?->store_name
            ?? 'Penjual PANEMU';
    }

    public function sellerCity(): ?string
    {
        return $this->farmerProfile?->city ?? $this->resellerProfile?->city;
    }

    public function sellerProvince(): ?string
    {
        return $this->farmerProfile?->province ?? $this->resellerProfile?->province;
    }

    public function isWholesaleQuantity(float|int|string $quantity): bool
    {
        return $this->wholesale_price_idr !== null
            && $this->wholesale_minimum_quantity !== null
            && (float) $quantity >= (float) $this->wholesale_minimum_quantity;
    }

    public function priceForQuantity(float|int|string $quantity): int
    {
        return $this->isWholesaleQuantity($quantity)
            ? $this->wholesale_price_idr
            : $this->price_idr;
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

    public function moderationHistories(): HasMany
    {
        return $this->hasMany(ProductModerationHistory::class)->orderByDesc('decided_at');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function stockReservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }
}
