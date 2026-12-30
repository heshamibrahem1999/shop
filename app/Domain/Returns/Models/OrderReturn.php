<?php

namespace App\Domain\Returns\Models;

use App\Domain\Ordering\Models\Order;
use App\Domain\Returns\Enums\ReturnStatus;
use App\Domain\Sellers\Models\Vendor;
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
 * @property ReturnStatus $status
 * @property ReturnStatus $status
 * @property Carbon|null $approved_at
 * @property Carbon|null $rejected_at
 * @property Carbon|null $received_at
 * @property Carbon|null $refunded_at
 */
#[Fillable([
    'order_id',
    'user_id',
    'vendor_id',
    'status',
    'refund_status',
    'currency',
    'refund_amount_minor',
    'reason',
    'vendor_note',
    'refund_note',
    'approved_at',
    'rejected_at',
    'received_at',
    'refunded_at',
])]
class OrderReturn extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return [
            'status' => ReturnStatus::class,
            'refund_amount_minor' => 'integer',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'received_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return HasMany<OrderReturnItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderReturnItem::class);
    }

    public function reference(): string
    {
        return 'R'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function formattedRefundAmount(): string
    {
        return MoneyFormatter::format(Money::ofMinor($this->refund_amount_minor, $this->currency));
    }

    public function refundStatusLabel(): string
    {
        return match ($this->refund_status) {
            'paid' => 'Refund paid',
            'not_due' => 'No refund due',
            default => 'Refund pending',
        };
    }
}
