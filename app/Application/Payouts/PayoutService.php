<?php

namespace App\Application\Payouts;

use App\Domain\Ordering\Models\Order;
use App\Domain\Payouts\Models\PayoutRequest;
use App\Domain\Payouts\Models\VendorLedgerEntry;
use App\Domain\Returns\Models\OrderReturn;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Store earnings and payouts.
 *
 * When an order is delivered the store earns the goods total after
 * any coupon (subtotal minus coupon discount); loyalty points and
 * gift cards are funded by the marketplace, so they do not reduce
 * store earnings. The marketplace commission is taken from that
 * amount at the store's rate. Both lines land in the immutable
 * vendor ledger, and the balance is their sum per currency.
 * A refunded return reverses its share of earnings and commission.
 */
final class PayoutService
{
    public function recordDelivered(Order $order): void
    {
        $exists = VendorLedgerEntry::query()
            ->where('order_id', $order->getKey())
            ->where('type', 'earning')
            ->exists();

        if ($exists) {
            return;
        }

        $vendor = $order->vendor ?? Vendor::query()->findOrFail($order->vendor_id);
        $baseMinor = max(0, $order->subtotal_minor - (int) $order->discount_minor);
        $commissionMinor = $this->commissionFor($baseMinor, (float) $vendor->commission_percent);

        VendorLedgerEntry::query()->create([
            'vendor_id' => $vendor->getKey(),
            'order_id' => $order->getKey(),
            'type' => 'earning',
            'currency' => $order->currency,
            'amount_minor' => $baseMinor,
            'description' => __('Earnings from order :reference', ['reference' => $order->reference()]),
        ]);

        if ($commissionMinor > 0) {
            VendorLedgerEntry::query()->create([
                'vendor_id' => $vendor->getKey(),
                'order_id' => $order->getKey(),
                'type' => 'commission',
                'currency' => $order->currency,
                'amount_minor' => -$commissionMinor,
                'description' => __('Marketplace commission (:percent%) on order :reference', [
                    'percent' => rtrim(rtrim(number_format((float) $vendor->commission_percent, 2, '.', ''), '0'), '.'),
                    'reference' => $order->reference(),
                ]),
            ]);
        }
    }

    /**
     * A refunded return gives the buyer their money back, so the
     * store's earnings for those items (and the commission on them)
     * are reversed in proportion to the refund.
     */
    public function reverseReturn(OrderReturn $return): void
    {
        $exists = VendorLedgerEntry::query()
            ->where('order_return_id', $return->getKey())
            ->where('type', 'earning_reversal')
            ->exists();

        if ($exists) {
            return;
        }

        $vendor = $return->vendor ?? Vendor::query()->findOrFail($return->vendor_id);
        $refundMinor = (int) $return->refund_amount_minor;
        $commissionMinor = $this->commissionFor($refundMinor, (float) $vendor->commission_percent);

        VendorLedgerEntry::query()->create([
            'vendor_id' => $vendor->getKey(),
            'order_id' => $return->order_id,
            'order_return_id' => $return->getKey(),
            'type' => 'earning_reversal',
            'currency' => $return->currency,
            'amount_minor' => -$refundMinor,
            'description' => __('Refund for returned items on order :reference', [
                'reference' => $return->order?->reference() ?? '#'.$return->order_id,
            ]),
        ]);

        if ($commissionMinor > 0) {
            VendorLedgerEntry::query()->create([
                'vendor_id' => $vendor->getKey(),
                'order_id' => $return->order_id,
                'order_return_id' => $return->getKey(),
                'type' => 'commission_reversal',
                'currency' => $return->currency,
                'amount_minor' => $commissionMinor,
                'description' => __('Commission returned for refunded items'),
            ]);
        }
    }

    public function commissionFor(int $baseMinor, float $percent): int
    {
        return (int) round($baseMinor * $percent / 100);
    }

    /**
     * Ledger balance per currency.
     *
     * @return array<string, int>
     */
    public function balances(Vendor $vendor): array
    {
        return VendorLedgerEntry::query()
            ->where('vendor_id', $vendor->getKey())
            ->selectRaw('currency, SUM(amount_minor) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    public function balance(Vendor $vendor, string $currency): int
    {
        return (int) VendorLedgerEntry::query()
            ->where('vendor_id', $vendor->getKey())
            ->where('currency', $currency)
            ->sum('amount_minor');
    }

    /**
     * Balance that can be requested now: the ledger balance minus
     * amounts already tied up in open payout requests.
     */
    public function availableBalance(Vendor $vendor, string $currency): int
    {
        $reserved = (int) PayoutRequest::query()
            ->where('vendor_id', $vendor->getKey())
            ->where('currency', $currency)
            ->whereIn('status', ['pending', 'approved'])
            ->sum('amount_minor');

        return $this->balance($vendor, $currency) - $reserved;
    }

    public function requestPayout(Vendor $vendor, User $requester, string $currency, int $amountMinor): PayoutRequest
    {
        if ($amountMinor < 1) {
            throw ValidationException::withMessages([
                'amount' => __('Enter an amount above zero.'),
            ]);
        }

        if ($amountMinor > $this->availableBalance($vendor, $currency)) {
            throw ValidationException::withMessages([
                'amount' => __('That is more than your available balance.'),
            ]);
        }

        return PayoutRequest::query()->create([
            'vendor_id' => $vendor->getKey(),
            'requested_by_user_id' => $requester->getKey(),
            'currency' => $currency,
            'amount_minor' => $amountMinor,
            'status' => 'pending',
        ]);
    }

    public function approve(PayoutRequest $request, User $admin): PayoutRequest
    {
        $this->assertStatus($request, 'pending');
        $request->forceFill([
            'status' => 'approved',
            'reviewed_by_user_id' => $admin->getKey(),
            'approved_at' => now(),
        ])->save();

        return $request;
    }

    public function reject(PayoutRequest $request, User $admin, ?string $note = null): PayoutRequest
    {
        if (! in_array($request->status, ['pending', 'approved'], true)) {
            throw ValidationException::withMessages([
                'payout' => __('Only an open payout request can be rejected.'),
            ]);
        }

        $request->forceFill([
            'status' => 'rejected',
            'reviewed_by_user_id' => $admin->getKey(),
            'note' => $note ?: $request->note,
            'rejected_at' => now(),
        ])->save();

        return $request;
    }

    /**
     * Marking paid writes the payout line into the ledger, which is
     * what actually lowers the store balance.
     */
    public function markPaid(PayoutRequest $request, User $admin, ?string $note = null): PayoutRequest
    {
        return DB::transaction(function () use ($request, $admin, $note): PayoutRequest {
            $request = PayoutRequest::query()->lockForUpdate()->findOrFail($request->getKey());
            $this->assertStatus($request, 'approved');

            VendorLedgerEntry::query()->create([
                'vendor_id' => $request->vendor_id,
                'payout_request_id' => $request->getKey(),
                'type' => 'payout',
                'currency' => $request->currency,
                'amount_minor' => -$request->amount_minor,
                'description' => __('Payout sent'),
            ]);

            $request->forceFill([
                'status' => 'paid',
                'reviewed_by_user_id' => $admin->getKey(),
                'note' => $note ?: $request->note,
                'paid_at' => now(),
            ])->save();

            return $request;
        });
    }

    private function assertStatus(PayoutRequest $request, string $expected): void
    {
        if ($request->status !== $expected) {
            throw ValidationException::withMessages([
                'payout' => __('This payout request is :status and cannot do that.', ['status' => $request->status]),
            ]);
        }
    }
}
