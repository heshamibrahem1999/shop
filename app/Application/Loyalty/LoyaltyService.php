<?php

namespace App\Application\Loyalty;

use App\Domain\Loyalty\Models\LoyaltyPointEntry;
use App\Domain\Ordering\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Loyalty points: earned when an order is delivered, spent at
 * checkout for a discount. Points are funded by the marketplace,
 * so spending them does not reduce store earnings.
 */
final class LoyaltyService
{
    public function balance(User $user): int
    {
        $points = (int) LoyaltyPointEntry::query()
            ->where('user_id', $user->getKey())
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->sum('points');

        return max(0, $points);
    }

    public function earnForOrder(Order $order): void
    {
        $exists = LoyaltyPointEntry::query()
            ->where('order_id', $order->getKey())
            ->where('type', 'earn')
            ->exists();

        if ($exists) {
            return;
        }

        $points = intdiv($order->total_minor, 100)
            * (int) config('shop.loyalty.earn_points_per_major', 1);

        if ($points < 1) {
            return;
        }

        $expiryMonths = (int) config('shop.loyalty.expiry_months', 12);

        LoyaltyPointEntry::query()->create([
            'user_id' => $order->user_id,
            'order_id' => $order->getKey(),
            'type' => 'earn',
            'points' => $points,
            'expires_at' => $expiryMonths > 0 ? now()->addMonths($expiryMonths) : null,
            'description' => __('Points earned from order :reference', ['reference' => $order->reference()]),
        ]);
    }

    /**
     * How many of the requested points can actually be spent on a
     * cart with this subtotal: limited by the balance and by the
     * share of the subtotal points may cover.
     */
    public function usablePoints(User $user, int $requestedPoints, int $subtotalMinor): int
    {
        if ($requestedPoints < 1) {
            return 0;
        }

        $balance = $this->balance($user);

        if ($balance < 1) {
            throw ValidationException::withMessages([
                'loyalty_points' => __('You have no loyalty points to spend yet.'),
            ]);
        }

        $maxDiscountMinor = intdiv(
            $subtotalMinor * (int) config('shop.loyalty.max_redeem_percent', 20),
            100,
        );
        $maxPointsByCap = intdiv($maxDiscountMinor, $this->minorPerPoint());

        return max(0, min($requestedPoints, $balance, $maxPointsByCap));
    }

    public function minorPerPoint(): int
    {
        return max(1, (int) config('shop.loyalty.redeem_minor_per_point', 10));
    }

    public function discountForPoints(int $points): int
    {
        return $points * $this->minorPerPoint();
    }

    public function recordRedeem(User $user, int $points, Order $firstOrder): void
    {
        if ($points < 1) {
            return;
        }

        LoyaltyPointEntry::query()->create([
            'user_id' => $user->getKey(),
            'order_id' => $firstOrder->getKey(),
            'type' => 'redeem',
            'points' => -$points,
            'description' => __('Points spent on order :reference', ['reference' => $firstOrder->reference()]),
        ]);
    }

    /**
     * Cancelling an order returns the points spent on it.
     */
    public function refundForCancelledOrder(Order $order): void
    {
        if ((int) $order->loyalty_points < 1) {
            return;
        }

        $exists = LoyaltyPointEntry::query()
            ->where('order_id', $order->getKey())
            ->where('type', 'redeem_refund')
            ->exists();

        if ($exists) {
            return;
        }

        LoyaltyPointEntry::query()->create([
            'user_id' => $order->user_id,
            'order_id' => $order->getKey(),
            'type' => 'redeem_refund',
            'points' => (int) $order->loyalty_points,
            'description' => __('Points returned for cancelled order :reference', ['reference' => $order->reference()]),
        ]);
    }

    /**
     * @return Collection<int, LoyaltyPointEntry>
     */
    public function history(User $user, int $limit = 50): Collection
    {
        return LoyaltyPointEntry::query()
            ->where('user_id', $user->getKey())
            ->with('order')
            ->latest()
            ->limit($limit)
            ->get();
    }
}
