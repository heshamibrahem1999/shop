<?php

namespace App\Application\GiftCards;

use App\Domain\GiftCards\Models\GiftCard;
use App\Domain\GiftCards\Models\GiftCardTransaction;
use App\Domain\Ordering\Models\Order;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Gift cards: created by admins with a balance in one currency,
 * spent at checkout (partial spends keep the remainder), and
 * refunded to the card when an order is cancelled. Like loyalty
 * points, gift cards are funded by the marketplace and do not
 * reduce store earnings.
 */
final class GiftCardService
{
    public function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function findUsable(string $code, bool $lock = false): GiftCard
    {
        $card = GiftCard::query()
            ->where('code', $this->normalizeCode($code))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if ($card === null) {
            throw ValidationException::withMessages([
                'gift_card_code' => __('That gift card code was not found.'),
            ]);
        }

        if (! $card->is_active) {
            throw ValidationException::withMessages([
                'gift_card_code' => __('That gift card is not active.'),
            ]);
        }

        if ($card->expires_at !== null && $card->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'gift_card_code' => __('That gift card has expired.'),
            ]);
        }

        if ($card->balance_minor < 1) {
            throw ValidationException::withMessages([
                'gift_card_code' => __('That gift card has no balance left.'),
            ]);
        }

        return $card;
    }

    /**
     * Take an amount off the card and record it in the usage ledger.
     */
    public function redeem(GiftCard $card, User $user, Order $firstOrder, int $amountMinor): void
    {
        if ($amountMinor < 1) {
            return;
        }

        $updated = GiftCard::query()
            ->whereKey($card->getKey())
            ->where('balance_minor', '>=', $amountMinor)
            ->decrement('balance_minor', $amountMinor);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'gift_card_code' => __('That gift card does not have enough balance.'),
            ]);
        }

        $balanceAfter = (int) GiftCard::query()->whereKey($card->getKey())->value('balance_minor');

        GiftCardTransaction::query()->create([
            'gift_card_id' => $card->getKey(),
            'order_id' => $firstOrder->getKey(),
            'user_id' => $user->getKey(),
            'type' => 'redeem',
            'amount_minor' => -$amountMinor,
            'balance_after_minor' => $balanceAfter,
        ]);
    }

    /**
     * Cancelling an order puts its gift-card amount back on the card.
     */
    public function refundForCancelledOrder(Order $order): void
    {
        if ((int) $order->gift_card_discount_minor < 1 || $order->gift_card_code === null) {
            return;
        }

        $card = GiftCard::query()->where('code', $order->gift_card_code)->first();

        if ($card === null) {
            return;
        }

        $exists = GiftCardTransaction::query()
            ->where('gift_card_id', $card->getKey())
            ->where('order_id', $order->getKey())
            ->where('type', 'refund')
            ->exists();

        if ($exists) {
            return;
        }

        GiftCard::query()
            ->whereKey($card->getKey())
            ->increment('balance_minor', (int) $order->gift_card_discount_minor);

        $balanceAfter = (int) GiftCard::query()->whereKey($card->getKey())->value('balance_minor');

        GiftCardTransaction::query()->create([
            'gift_card_id' => $card->getKey(),
            'order_id' => $order->getKey(),
            'user_id' => $order->user_id,
            'type' => 'refund',
            'amount_minor' => (int) $order->gift_card_discount_minor,
            'balance_after_minor' => $balanceAfter,
        ]);
    }
}
