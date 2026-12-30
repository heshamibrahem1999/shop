<?php

namespace App\Livewire\Vendor\Payouts;

use App\Application\Payouts\PayoutService;
use App\Domain\Payouts\Models\VendorLedgerEntry;
use App\Domain\Sellers\Models\Vendor;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Store balance from delivered orders (minus commission), payout
 * requests, and the ledger behind them.
 */
#[Layout('layouts.app')]
#[Title('Payouts')]
final class Index extends Component
{
    use WithPagination;

    public Vendor $vendor;

    public string $currency = 'EGP';

    public string $amount = '';

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('update', $vendor);
        $this->vendor = $vendor;
        $this->currency = $vendor->default_currency ?: 'EGP';
    }

    public function requestPayout(): void
    {
        Gate::authorize('update', $this->vendor);

        $validated = $this->validate([
            'currency' => ['required', 'string', Rule::in(['EGP', 'USD', 'SAR', 'AED'])],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $amountMinor = Money::of($validated['amount'], $validated['currency'])
            ->getMinorAmount()->toInt();

        app(PayoutService::class)->requestPayout(
            $this->vendor,
            auth()->user(),
            $validated['currency'],
            $amountMinor,
        );

        $this->amount = '';
        session()->flash('status', __('Payout requested. Shop administration will review it.'));
    }

    public function render(): View
    {
        $payouts = app(PayoutService::class);
        $balances = $payouts->balances($this->vendor);

        $available = [];

        foreach (array_keys($balances) as $currency) {
            $available[$currency] = $payouts->availableBalance($this->vendor, $currency);
        }

        return view('livewire.vendor.payouts.index', [
            'balances' => $balances,
            'available' => $available,
            'requests' => $this->vendor->payoutRequests()
                ->latest()
                ->limit(20)
                ->get(),
            'entries' => VendorLedgerEntry::query()
                ->where('vendor_id', $this->vendor->getKey())
                ->with('order')
                ->latest()
                ->paginate(20),
        ]);
    }
}
