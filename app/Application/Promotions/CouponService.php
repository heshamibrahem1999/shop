<?php

namespace App\Application\Promotions;

use App\Domain\Promotions\Enums\CouponType;
use App\Domain\Promotions\Models\Coupon;
use App\Models\User;
use App\Support\Money\MoneyFormatter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Coupon rules for checkout.
 *
 * A coupon is scoped to one currency, matching how a cart splits into
 * one order per vendor and currency. Only order groups in the coupon's
 * currency are discounted; the total discount is shared across those
 * groups in proportion to their subtotals (rounding remainder goes to
 * the largest group), so every vendor order carries its fair share and
 * the parts always add up to the promised total.
 */
final class CouponService
{
    public function normalizeCode(string $code): string
    {
        return Str::upper(trim($code));
    }

    /**
     * Find a coupon and check every rule that does not depend on the
     * cart contents: existence, active flag, expiry and usage limits.
     * Pass $lock inside the checkout transaction so two buyers cannot
     * both spend the last allowed use.
     */
    public function findUsable(string $code, User $user, bool $lock = false): Coupon
    {
        $query = Coupon::query()->where('code', $this->normalizeCode($code));

        if ($lock) {
            $query->lockForUpdate();
        }

        $coupon = $query->first();

        if ($coupon === null) {
            throw ValidationException::withMessages([
                'coupon_code' => 'That coupon code is not valid.',
            ]);
        }

        if (! $coupon->is_active) {
            throw ValidationException::withMessages([
                'coupon_code' => 'That coupon is no longer active.',
            ]);
        }

        if ($coupon->isExpired()) {
            throw ValidationException::withMessages([
                'coupon_code' => 'That coupon has expired.',
            ]);
        }

        if ($coupon->max_uses !== null && $coupon->usages()->count() >= $coupon->max_uses) {
            throw ValidationException::withMessages([
                'coupon_code' => 'That coupon has reached its usage limit.',
            ]);
        }

        if (
            $coupon->per_user_limit !== null
            && $coupon->usages()->where('user_id', $user->getKey())->count() >= $coupon->per_user_limit
        ) {
            throw ValidationException::withMessages([
                'coupon_code' => 'You have already used that coupon the maximum number of times.',
            ]);
        }

        return $coupon;
    }

    /**
     * Total discount in minor units for an eligible subtotal, after the
     * minimum-subtotal rule. Throws when the cart cannot use the coupon.
     */
    public function discountForSubtotal(Coupon $coupon, int $eligibleSubtotalMinor): int
    {
        if ($eligibleSubtotalMinor < 1) {
            throw ValidationException::withMessages([
                'coupon_code' => "That coupon applies to orders in {$coupon->currency}; your cart has none.",
            ]);
        }

        if (
            $coupon->min_subtotal_minor !== null
            && $eligibleSubtotalMinor < $coupon->min_subtotal_minor
        ) {
            throw ValidationException::withMessages([
                'coupon_code' => 'That coupon needs a subtotal of at least '
                    .MoneyFormatter::formatMinor($coupon->min_subtotal_minor, $coupon->currency).'.',
            ]);
        }

        $discount = $coupon->type === CouponType::Percent
            ? intdiv($eligibleSubtotalMinor * (int) $coupon->percent_off, 100)
            : (int) $coupon->amount_minor;

        return max(0, min($discount, $eligibleSubtotalMinor));
    }

    /**
     * Split the total discount across order groups.
     *
     * @param  array<string, int>  $groupSubtotals  group key => subtotal minor (coupon currency only)
     * @return array<string, int> group key => discount minor
     */
    public function allocate(Coupon $coupon, array $groupSubtotals): array
    {
        $eligible = array_filter($groupSubtotals, fn (int $subtotal): bool => $subtotal > 0);
        $totalSubtotal = (int) array_sum($eligible);
        $totalDiscount = $this->discountForSubtotal($coupon, $totalSubtotal);

        $allocation = [];
        $allocated = 0;

        foreach ($eligible as $key => $subtotal) {
            $share = $totalSubtotal > 0
                ? intdiv($totalDiscount * $subtotal, $totalSubtotal)
                : 0;
            $allocation[$key] = min($share, $subtotal);
            $allocated += $allocation[$key];
        }

        // Hand the rounding remainder to the largest group so the parts
        // add up exactly to the total discount.
        $remainder = $totalDiscount - $allocated;

        if ($remainder > 0 && $allocation !== []) {
            $largestKey = array_keys($eligible, max($eligible), true)[0];
            $allocation[$largestKey] = min(
                $allocation[$largestKey] + $remainder,
                $eligible[$largestKey],
            );
        }

        return $allocation;
    }
}
