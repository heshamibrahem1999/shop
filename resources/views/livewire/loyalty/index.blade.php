<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Loyalty points') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Your points') }}</h1>

    <section class="stat-card mt-8">
        <p class="stat-card__label">{{ __('Points balance') }}</p>
        <p class="stat-card__value">{{ number_format($balance) }}</p>
        <p class="mt-2 max-w-xl text-sm leading-6 text-slate-500">
            {{ __('You earn points when an order is delivered. At checkout each point takes :amount off, up to :percent% of your subtotal.', [
                'amount' => \App\Support\Money\MoneyFormatter::formatMinor($minorPerPoint, 'EGP'),
                'percent' => $maxRedeemPercent,
            ]) }}
        </p>
        <a href="{{ route('products.index') }}" class="btn btn-primary mt-5">{{ __('Browse products') }}</a>
    </section>

    <section class="card mt-6 p-6" aria-labelledby="points-history-title">
        <h2 id="points-history-title" class="text-lg font-semibold text-slate-950">{{ __('Points history') }}</h2>
        <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($entries as $entry)
                <li wire:key="points-{{ $entry->getKey() }}" class="flex items-center justify-between gap-3 py-3 text-sm">
                    <span>
                        <span class="font-medium text-slate-900">{{ $entry->description ?: __(ucfirst(str_replace('_', ' ', $entry->type))) }}</span>
                        <span class="block text-xs text-slate-500">
                            {{ $entry->created_at->translatedFormat('M j, Y') }}
                            @if ($entry->expires_at && $entry->points > 0)
                                · {{ $entry->isExpired() ? __('Expired') : __('Expires :date', ['date' => $entry->expires_at->translatedFormat('M j, Y')]) }}
                            @endif
                        </span>
                    </span>
                    <span class="font-bold {{ $entry->points >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                        {{ $entry->points >= 0 ? '+' : '' }}{{ number_format($entry->points) }}
                    </span>
                </li>
            @empty
                <li class="py-4 text-sm text-slate-500">{{ __('No points yet. They arrive when your first order is delivered.') }}</li>
            @endforelse
        </ul>
    </section>
</div>
