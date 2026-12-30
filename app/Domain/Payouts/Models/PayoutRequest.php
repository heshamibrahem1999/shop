<?php

namespace App\Domain\Payouts\Models;

use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use App\Support\Models\HasPublicId;
use App\Support\Money\MoneyFormatter;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $approved_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $rejected_at
 */
#[Fillable([
    'vendor_id',
    'requested_by_user_id',
    'reviewed_by_user_id',
    'currency',
    'amount_minor',
    'status',
    'note',
    'approved_at',
    'paid_at',
    'rejected_at',
])]
class PayoutRequest extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function formattedAmount(): string
    {
        return MoneyFormatter::format(Money::ofMinor($this->amount_minor, $this->currency));
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'approved'], true);
    }
}
