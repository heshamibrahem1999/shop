<?php

namespace App\Models;

use App\Domain\Identity\Enums\AccountType;
use App\Domain\Identity\Models\Address;
use App\Domain\Loyalty\Models\LoyaltyPointEntry;
use App\Domain\Ordering\Models\Cart;
use App\Domain\Ordering\Models\Order;
use App\Domain\Promotions\Models\CouponUsage;
use App\Domain\Returns\Models\OrderReturn;
use App\Domain\Reviews\Models\ProductReview;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Sellers\Models\VendorMembership;
use App\Domain\Storefront\Models\WishlistItem;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property AccountType $account_type
 * @property bool $is_admin
 * @property string $locale
 * @property AccountType $account_type
 * @property Carbon|null $email_verified_at
 */
#[Fillable(['name', 'email', 'password', 'account_type', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    public function isBuyer(): bool
    {
        return $this->account_type === AccountType::Buyer;
    }

    public function isSeller(): bool
    {
        return $this->account_type === AccountType::Seller;
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    /**
     * Where this account lands after signing in when no intended
     * destination was stored.
     */
    public function homeRoute(): string
    {
        if ($this->isAdmin()) {
            return route('admin.dashboard');
        }

        return $this->isSeller() ? route('vendor.index') : route('home');
    }

    /**
     * Team members invited from a buyer account keep that account type
     * but still need the store workspace.
     */
    public function hasActiveVendorMembership(): bool
    {
        return $this->vendorMemberships()
            ->where('status', VendorMembershipStatus::Active->value)
            ->exists();
    }

    /** @return HasMany<VendorMembership, $this> */
    public function vendorMemberships(): HasMany
    {
        return $this->hasMany(VendorMembership::class);
    }

    /** @return BelongsToMany<Vendor, $this, Pivot, 'membership'> */
    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'vendor_memberships')
            ->as('membership')
            ->withPivot(['id', 'status', 'invited_by_user_id', 'joined_at'])
            ->withTimestamps();
    }

    /** @return HasOne<Cart, $this> */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<ProductReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /** @return HasMany<CouponUsage, $this> */
    public function couponUsages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    /** @return HasMany<Address, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /** @return HasMany<WishlistItem, $this> */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    /** @return HasMany<LoyaltyPointEntry, $this> */
    public function loyaltyPointEntries(): HasMany
    {
        return $this->hasMany(LoyaltyPointEntry::class);
    }

    /** @return HasMany<OrderReturn, $this> */
    public function orderReturns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'account_type' => AccountType::class,
            'is_admin' => 'boolean',
            'cart_reminders_opt_out' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
