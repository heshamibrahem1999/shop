<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        {{ __('← :name dashboard', ['name' => $vendor->name]) }}
    </a>

    <p class="eyebrow mt-6">{{ __('Payouts') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Balance & payouts') }}</h1>
    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
        {{ __('Delivered orders add their goods total to your balance, minus the :percent% marketplace commission. Request a payout and shop administration will review and send it.', ['percent' => rtrim(rtrim(number_format((float) $vendor->commission_percent, 2, '.', ''), '0'), '.')]) }}
    </p>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($balances as $balanceCurrency => $balanceMinor)
            <section class="stat-card" wire:key="balance-{{ $balanceCurrency }}">
                <p class="stat-card__label">{{ __('Balance') }} ({{ $balanceCurrency }})</p>
                <p class="stat-card__value">{{ \App\Support\Money\MoneyFormatter::formatMinor($balanceMinor, $balanceCurrency) }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ __('Available to request: :amount', ['amount' => \App\Support\Money\MoneyFormatter::formatMinor($available[$balanceCurrency] ?? 0, $balanceCurrency)]) }}
                </p>
            </section>
        @empty
            <section class="stat-card">
                <p class="stat-card__label">{{ __('Balance') }}</p>
                <p class="stat-card__value">{{ \App\Support\Money\MoneyFormatter::formatMinor(0, $vendor->default_currency ?: 'EGP') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ __('Earnings appear here when orders are delivered.') }}</p>
            </section>
        @endforelse
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
        <section class="card h-fit p-6" aria-labelledby="request-title">
            <h2 id="request-title" class="text-lg font-semibold text-slate-950">{{ __('Request a payout') }}</h2>
            <form wire:submit="requestPayout" class="mt-4 space-y-4">
                <div>
                    <label class="label" for="payout-currency">{{ __('Currency') }}</label>
                    <select id="payout-currency" wire:model="currency" class="input">
                        @foreach (['EGP', 'USD', 'SAR', 'AED'] as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('currency') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="payout-amount">{{ __('Amount') }}</label>
                    <input id="payout-amount" type="number" step="0.01" min="0" wire:model="amount" class="input">
                    @error('amount') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-primary w-full">{{ __('Request payout') }}</button>
            </form>

            @if ($requests->isNotEmpty())
                <h3 class="mt-8 text-sm font-semibold text-slate-950">{{ __('Your requests') }}</h3>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($requests as $request)
                        <li wire:key="payout-request-{{ $request->getKey() }}" class="flex items-center justify-between gap-3 py-3">
                            <span>
                                <span class="font-semibold text-slate-900">{{ $request->formattedAmount() }}</span>
                                <span class="block text-xs text-slate-500">{{ $request->created_at->translatedFormat('M j, Y') }}@if ($request->paid_at) · {{ __('Paid') }} {{ $request->paid_at->translatedFormat('M j, Y') }}@endif</span>
                            </span>
                            <span class="badge badge-brand">{{ __(ucfirst($request->status)) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card p-6" aria-labelledby="ledger-title">
            <h2 id="ledger-title" class="text-lg font-semibold text-slate-950">{{ __('Earnings history') }}</h2>
            <div class="table-wrap mt-4">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('When') }}</th>
                            <th>{{ __('Details') }}</th>
                            <th class="text-end">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            <tr wire:key="ledger-{{ $entry->getKey() }}">
                                <td class="whitespace-nowrap">{{ $entry->created_at->translatedFormat('M j, Y') }}</td>
                                <td>
                                    {{ $entry->description ?: __(ucfirst(str_replace('_', ' ', $entry->type))) }}
                                    @if ($entry->order)
                                        <span class="block text-xs text-slate-500">{{ __('Order') }} {{ $entry->order->reference() }}</span>
                                    @endif
                                </td>
                                <td class="text-end font-semibold {{ $entry->amount_minor >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                                    {{ $entry->amount_minor >= 0 ? '+' : '−' }}{{ \App\Support\Money\MoneyFormatter::formatMinor(abs($entry->amount_minor), $entry->currency) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-slate-500">{{ __('No earnings yet. Delivered orders will appear here.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $entries->links() }}</div>
        </section>
    </div>
</div>
