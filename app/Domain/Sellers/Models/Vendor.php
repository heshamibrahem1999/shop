<?php

namespace App\Domain\Sellers\Models;

use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Models\Order;
use App\Domain\Payouts\Models\PayoutRequest;
use App\Domain\Payouts\Models\VendorLedgerEntry;
use App\Domain\Returns\Models\OrderReturn;
use App\Domain\Reviews\Models\ProductReview;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Shipping\Models\ShippingZone;
use App\Models\User;
use App\Support\Models\HasPublicId;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property VendorStatus $status
 * @property string|null $default_currency
 * @property Carbon|null $vacation_until
 */
#[Fillable([
    'name',
    'slug',
    'legal_name',
    'email',
    'phone',
    'status',
    'vacation_mode',
    'vacation_message',
    'vacation_until',
    'default_currency',
    'commission_percent',
    'low_stock_threshold',
    'settings',
    'created_by_user_id',
])]
class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory, HasPublicId;

    protected static function newFactory(): VendorFactory
    {
        return VendorFactory::new();
    }

    protected function casts(): array
    {
        return [
            'status' => VendorStatus::class,
            'vacation_mode' => 'boolean',
            'vacation_until' => 'date',
            'settings' => 'array',
            'low_stock_threshold' => 'integer',
            'commission_percent' => 'decimal:2',
        ];
    }

    /**
     * True while the owner has paused selling. A return date in the
     * past ends the pause on its own, so no scheduled job is needed
     * for the store to reopen.
     */
    public function isOnVacation(): bool
    {
        if (! $this->vacation_mode) {
            return false;
        }

        return $this->vacation_until === null
            || $this->vacation_until->gte(today());
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<OrderReturn, $this> */
    public function orderReturns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    /** @return HasMany<VendorLedgerEntry, $this> */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(VendorLedgerEntry::class);
    }

    /** @return HasMany<PayoutRequest, $this> */
    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PayoutRequest::class);
    }

    /** @return HasMany<ShippingZone, $this> */
    public function shippingZones(): HasMany
    {
        return $this->hasMany(ShippingZone::class);
    }

    /** @return HasManyThrough<ProductReview, Product, $this> */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            ProductReview::class,
            Product::class,
            'vendor_id',
            'product_id',
            'id',
            'id',
        );
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return HasMany<VendorMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(VendorMembership::class);
    }

    /** @return BelongsToMany<User, $this, Pivot, 'membership'> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'vendor_memberships')
            ->as('membership')
            ->withPivot(['id', 'status', 'invited_by_user_id', 'joined_at'])
            ->withTimestamps();
    }

    /** @return BelongsToMany<User, $this, Pivot, 'membership'> */
    public function activeMembers(): BelongsToMany
    {
        return $this->members()
            ->wherePivot('status', VendorMembershipStatus::Active->value);
    }
}
