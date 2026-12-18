<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FarmerProfile extends Model
{
    protected $fillable = [
        'user_id',
        'farm_name',
        'description',
        'contact_email',
        'profile_image_path',
        'phone',
        'province',
        'city',
        'district',
        'village',
        'address',
        'latitude',
        'longitude',
        'operating_days',
        'opening_time',
        'closing_time',
        'store_status',
        'holiday_note',
        'review_status',
        'reviewed_at',
        'reviewed_by',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'operating_days' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
