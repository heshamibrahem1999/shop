<?php

namespace App\Domain\Payouts\Models;

use App\Domain\Ordering\Models\Order;
use App\Domain\Returns\Models\OrderReturn;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One immutable line in a store's money ledger. Balances are the
 * sum of entries; corrections are new entries, never edits.
 */
#[Fillable([
    'vendor_id',
    'order_id',
    'order_return_id',
    'payout_request_id',
    'type',
    'currency',
    'amount_minor',
    'description',
])]
class VendorLedgerEntry extends Model
{
    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Vendor ledger entries are immutable.'));
        static::deleting(fn () => throw new LogicException('Vendor ledger entries are immutable.'));
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<OrderReturn, $this> */
    public function orderReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class);
    }

    /** @return BelongsTo<PayoutRequest, $this> */
    public function payoutRequest(): BelongsTo
    {
        return $this->belongsTo(PayoutRequest::class);
    }
}
