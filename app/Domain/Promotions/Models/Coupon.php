<?php

namespace App\Domain\Promotions\Models;

use App\Domain\Promotions\Enums\CouponType;
use App\Support\Models\HasPublicId;
use App\Support\Money\MoneyFormatter;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property CouponType $type
 * @property bool $is_active
 * @property CouponType $type
 * @property Carbon|null $expires_at
 */
#[Fillable([
    'code',
    'type',
    'percent_off',
    'amount_minor',
    'currency',
    'min_subtotal_minor',
    'max_uses',
    'per_user_limit',
    'expires_at',
    'is_active',
])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory, HasPublicId;

    protected static function newFactory(): CouponFactory
    {
        return CouponFactory::new();
    }

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'percent_off' => 'integer',
            'amount_minor' => 'integer',
            'min_subtotal_minor' => 'integer',
            'max_uses' => 'integer',
            'per_user_limit' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<CouponUsage, $this> */
    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function describe(): string
    {
        return $this->type === CouponType::Percent
            ? "{$this->percent_off}% off"
            : MoneyFormatter::formatMinor((int) $this->amount_minor, $this->currency).' off';
    }
}
