<?php

namespace App\Livewire\Loyalty;

use App\Application\Loyalty\LoyaltyService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The buyer's points balance and history.
 */
#[Layout('layouts.app')]
#[Title('Loyalty points')]
final class Index extends Component
{
    public function render(): View
    {
        $loyalty = app(LoyaltyService::class);
        $user = auth()->user();

        return view('livewire.loyalty.index', [
            'balance' => $loyalty->balance($user),
            'minorPerPoint' => $loyalty->minorPerPoint(),
            'maxRedeemPercent' => (int) config('shop.loyalty.max_redeem_percent', 20),
            'entries' => $loyalty->history($user),
        ]);
    }
}
