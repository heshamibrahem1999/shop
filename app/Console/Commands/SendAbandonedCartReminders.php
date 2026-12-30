<?php

namespace App\Console\Commands;

use App\Domain\Ordering\Models\Cart;
use App\Notifications\AbandonedCartNotification;
use Illuminate\Console\Command;

/**
 * Reminds signed-in shoppers about carts left idle for over a day.
 * Each cart state is reminded about once: if the shopper changes
 * the cart afterwards and leaves it again, a new reminder can go
 * out after another idle day. Shoppers who opted out are skipped.
 */
final class SendAbandonedCartReminders extends Command
{
    protected $signature = 'shop:send-cart-reminders';

    protected $description = 'Send reminders for carts left idle for over 24 hours';

    public function handle(): int
    {
        $idleSince = now()->subDay();
        $sent = 0;

        Cart::query()
            ->with(['user', 'items.product'])
            ->whereHas('items')
            ->where('updated_at', '<=', $idleSince)
            ->where(fn ($query) => $query
                ->whereNull('reminder_sent_at')
                ->orWhereColumn('reminder_sent_at', '<', 'updated_at'))
            ->whereHas('user', fn ($query) => $query
                ->where('cart_reminders_opt_out', false))
            ->chunkById(100, function ($carts) use (&$sent): void {
                foreach ($carts as $cart) {
                    $names = $cart->items
                        ->map(fn ($item): ?string => $item->product?->name)
                        ->filter()
                        ->unique()
                        ->take(3)
                        ->values()
                        ->all();

                    if ($names === [] || $cart->user === null) {
                        continue;
                    }

                    $cart->user->notify(new AbandonedCartNotification(
                        $names,
                        (int) $cart->items->sum('quantity'),
                    ));

                    // Stamp without touching updated_at, so the
                    // idle clock keeps running from the last change.
                    $cart->forceFill(['reminder_sent_at' => now()])->saveQuietly();
                    $sent++;
                }
            });

        $this->info("Sent {$sent} abandoned cart reminder(s).");

        return self::SUCCESS;
    }
}
