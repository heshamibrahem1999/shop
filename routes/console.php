<?php

use App\Domain\Ordering\Models\Cart;
use App\Domain\Promotions\Models\Coupon;
use App\Domain\Sellers\Models\VendorTeamInvitation;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expired coupons stop working at checkout already; deactivate them so
// the admin list stays honest. Used coupons are kept for history.
Schedule::call(function (): void {
    Coupon::query()
        ->where('is_active', true)
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->update(['is_active' => false]);
})->daily()->name('deactivate-expired-coupons')->withoutOverlapping();

// Team invitations expire after 14 days; drop the dead rows.
Schedule::call(function (): void {
    VendorTeamInvitation::query()
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->name('prune-expired-team-invitations')->withoutOverlapping();

// Abandoned account carts older than 60 days are cleared. Guest carts
// live in the session and expire with it.
Schedule::call(function (): void {
    Cart::query()
        ->where('updated_at', '<', now()->subDays(60))
        ->each(fn (Cart $cart) => $cart->delete());
})->weekly()->name('prune-abandoned-carts')->withoutOverlapping();

// Remind shoppers about carts left idle for over a day (once per
// cart state, opt-out respected by the command itself).
Schedule::command('shop:send-cart-reminders')->hourly()->withoutOverlapping();

// Keep the sitemap cache warm for crawlers.
Schedule::command('shop:warm-sitemap')->daily()->withoutOverlapping();

// Horizon metrics snapshot (no-op without Redis/Horizon running).
Schedule::command('horizon:snapshot')->everyFiveMinutes()->withoutOverlapping();
