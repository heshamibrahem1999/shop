<?php

namespace App\Domain\GiftCards\Models;

use App\Models\User;
use App\Support\Models\HasPublicId;
use App\Support\Money\MoneyFormatter;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $expires_at
 */
#[Fillable([
    'code',
    'currency',
    'initial_balance_minor',
    'balance_minor',
    'is_active',
    'expires_at',
    'created_by_user_id',
])]
class GiftCard extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return [
            'initial_balance_minor' => 'integer',
            'balance_minor' => 'integer',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    /** @return HasMany<GiftCardTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(GiftCardTransaction::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function isUsable(): bool
    {
        return $this->is_active
            && $this->balance_minor > 0
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function formattedBalance(): string
    {
        return MoneyFormatter::format(Money::ofMinor($this->balance_minor, $this->currency));
    }

    public function formattedInitialBalance(): string
    {
        return MoneyFormatter::format(Money::ofMinor($this->initial_balance_minor, $this->currency));
    }
}
