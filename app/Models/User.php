<?php

namespace App\Models;

use App\Models\Role;
use App\Models\FarmerProfile;
use App\Models\BuyerProfile;
use App\Models\ResellerProfile;
use App\Models\UserProfile;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\OtpVerification;
use App\Notifications\AccountVerifiedNotification;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;


#[Fillable([
    'name',
    'email',
    'phone',
    'password',
    'google_id',
    'preferred_city',
    'preferred_province',
    'email_verified_at',
    'phone_verified_at',
    'account_verified_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    private bool $accountVerificationJustCompleted = false;

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
                    ->withTimestamps();
    }

    /**
     * @return list<string>
     */
    public function approvedSellerTypes(): array
    {
        return collect(['farmer', 'reseller'])
            ->filter(fn (string $sellerType) => $this->hasApprovedSellerRole($sellerType))
            ->values()
            ->all();
    }

    public function hasApprovedSellerRole(string $sellerType): bool
    {
        if (! in_array($sellerType, ['farmer', 'reseller'], true)) {
            return false;
        }

        $hasRole = $this->roles()->where('slug', $sellerType)->exists();
        $hasApprovedProfile = $sellerType === 'farmer'
            ? $this->farmerProfile()->where('review_status', 'approved')->exists()
            : $this->resellerProfile()->where('review_status', 'approved')->exists();

        return $hasRole && $hasApprovedProfile;
    }

    public function hasBuyerAccess(): bool
    {
        return $this->roles()->where('slug', 'buyer')->exists()
            || $this->hasApprovedSellerRole('reseller');
    }

    public function farmerProfile(): HasOne
    {
        return $this->hasOne(FarmerProfile::class);
    }

    public function buyerProfile(): HasOne
    {
        return $this->hasOne(BuyerProfile::class);
    }

    public function resellerProfile(): HasOne
    {
        return $this->hasOne(ResellerProfile::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function conversationsAsBuyer(): HasMany
    {
        return $this->hasMany(Conversation::class, 'buyer_id');
    }

    public function conversationsAsSeller(): HasMany
    {
        return $this->hasMany(Conversation::class, 'seller_id');
    }

    public function conversationMessages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'sender_user_id');
    }

    public function conversationOffers(): HasMany
    {
        return $this->hasMany(ConversationOffer::class, 'sender_user_id');
    }

    public function otpVerifications(): HasMany
    {
    return $this->hasMany(OtpVerification::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function purchaseRequestsAsBuyer(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class, 'buyer_id');
    }

    public function purchaseRequestsAsSeller(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class, 'seller_id');
    }

    public function checkoutsAsBuyer(): HasMany
    {
        return $this->hasMany(CheckoutTransaction::class, 'buyer_id');
    }

    public function ordersAsSeller(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_user_id');
    }

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            $user->accountVerificationJustCompleted = $user->isDirty('account_verified_at')
                && $user->getOriginal('account_verified_at') === null
                && $user->account_verified_at !== null;
        });

        static::updated(function (User $user): void {
            if ($user->accountVerificationJustCompleted) {
                $user->notify(new AccountVerifiedNotification);
                $user->accountVerificationJustCompleted = false;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'account_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
