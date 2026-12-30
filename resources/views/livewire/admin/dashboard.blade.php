<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Marketplace overview') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <section class="stat-card">
            <p class="stat-card__label">{{ __('Vendors') }}</p>
            <p class="stat-card__value">{{ $vendorsTotal }}</p>
            <ul class="mt-3 space-y-1 text-xs text-slate-500">
                @foreach ($vendorStatuses as $status)
                    <li class="flex justify-between"><span>{{ $status->label() }}</span><span class="font-semibold text-slate-700">{{ $vendorCounts[$status->value] ?? 0 }}</span></li>
                @endforeach
            </ul>
            @if (($vendorCounts['pending'] ?? 0) > 0)
                <a href="{{ route('admin.vendors.index', ['status' => 'pending']) }}" class="mt-4 inline-flex text-sm font-semibold text-brand-700 hover:text-brand-800">{{ __('Review pending stores →') }}</a>
            @endif
        </section>

        <section class="stat-card">
            <p class="stat-card__label">{{ __('Products') }}</p>
            <p class="stat-card__value">{{ $productsTotal }}</p>
            <ul class="mt-3 space-y-1 text-xs text-slate-500">
                @foreach ($productStatuses as $status)
                    <li class="flex justify-between"><span>{{ $status->label() }}</span><span class="font-semibold text-slate-700">{{ $productCounts[$status->value] ?? 0 }}</span></li>
                @endforeach
            </ul>
        </section>

        <section class="stat-card">
            <p class="stat-card__label">{{ __('Orders') }}</p>
            <p class="stat-card__value">{{ $ordersTotal }}</p>
            <ul class="mt-3 space-y-1 text-xs text-slate-500">
                @foreach ($orderStatuses as $status)
                    <li class="flex justify-between"><span>{{ $status->label() }}</span><span class="font-semibold text-slate-700">{{ $orderCounts[$status->value] ?? 0 }}</span></li>
                @endforeach
            </ul>
        </section>

        <section class="stat-card">
            <p class="stat-card__label">{{ __('Revenue collected') }}</p>
            @forelse ($revenueByCurrency as $currency => $minor)
                <p class="mt-3 text-2xl font-extrabold text-slate-950">{{ \App\Support\Money\MoneyFormatter::formatMinor((int) $minor, $currency) }}</p>
            @empty
                <p class="mt-3 text-2xl font-extrabold text-slate-950">—</p>
            @endforelse
            <p class="mt-3 text-xs leading-5 text-slate-500">Delivered or paid orders, by currency. {{ $usersTotal }} registered {{ __(Str::plural('account', $usersTotal)) }}.</p>
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="card p-6" aria-labelledby="orders-chart-title">
            <h2 id="orders-chart-title" class="text-lg font-semibold text-slate-950">{{ __('Orders — last 14 days') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Placed orders per day, cancellations excluded.') }}</p>
            @php($maxOrders = max(1, collect($stats['days'])->max('orders')))
            @php($chartWidth = 720)
            @php($chartHeight = 180)
            @php($barSlot = $chartWidth / max(1, count($stats['days'])))
            <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight + 34 }}" class="mt-5 w-full" role="img"
                aria-label="{{ __('Bar chart of orders placed per day for the last 14 days') }}">
                @foreach ($stats['days'] as $index => $day)
                    @php($barHeight = $day['orders'] > 0 ? max(6, (int) round($day['orders'] / $maxOrders * $chartHeight)) : 2)
                    @php($x = $index * $barSlot + $barSlot * 0.18)
                    @php($barWidth = $barSlot * 0.64)
                    <rect x="{{ $x }}" y="{{ $chartHeight - $barHeight }}" width="{{ $barWidth }}" height="{{ $barHeight }}" rx="5" fill="#0f766e">
                        <title>{{ $day['label'] }}: {{ $day['orders'] }} {{ __('orders') }}</title>
                    </rect>
                    <text x="{{ $x + $barWidth / 2 }}" y="{{ $chartHeight + 16 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $day['label'] }}</text>
                    <text x="{{ $x + $barWidth / 2 }}" y="{{ $chartHeight + 30 }}" text-anchor="middle" font-size="10" font-weight="700" fill="#334155">{{ $day['orders'] }}</text>
                @endforeach
                @foreach ([0.25, 0.5, 0.75] as $gridFraction)
                    <line x1="0" y1="{{ $chartHeight * (1 - $gridFraction) }}" x2="{{ $chartWidth }}" y2="{{ $chartHeight * (1 - $gridFraction) }}" stroke="#eef2f0" stroke-width="1"/>
                @endforeach
                <line x1="0" y1="{{ $chartHeight }}" x2="{{ $chartWidth }}" y2="{{ $chartHeight }}" stroke="#e2e8f0" stroke-width="1"/>
            </svg>
            @if (collect($stats['days'])->where('orders', '>', 0)->count() <= 2)
                <p class="mt-2 text-xs text-slate-500">{{ __('Only a few days with orders so far — the chart fills in as orders come in.') }}</p>
            @endif
        </section>

        <section class="card p-6" aria-labelledby="revenue-chart-title">
            <h2 id="revenue-chart-title" class="text-lg font-semibold text-slate-950">{{ __('Revenue collected — last 14 days') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Delivered or paid orders, by currency.') }}</p>
            @forelse ($stats['revenue_by_currency'] as $currency => $series)
                @php($maxRevenue = max(1, collect($series)->max('revenue_minor')))
                @php($chartWidth = 720)
                @php($chartHeight = 180)
                @php($barSlot = $chartWidth / max(1, count($series)))
                <p class="mt-4 text-sm font-bold text-slate-700">{{ $currency }}</p>
                <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight + 34 }}" class="mt-2 w-full" role="img"
                    aria-label="{{ __('Bar chart of collected revenue in :currency per day for the last 14 days', ['currency' => $currency]) }}">
                    @foreach ($series as $index => $day)
                        @php($barHeight = $day['revenue_minor'] > 0 ? max(6, (int) round($day['revenue_minor'] / $maxRevenue * $chartHeight)) : 2)
                        @php($x = $index * $barSlot + $barSlot * 0.18)
                        @php($barWidth = $barSlot * 0.64)
                        <rect x="{{ $x }}" y="{{ $chartHeight - $barHeight }}" width="{{ $barWidth }}" height="{{ $barHeight }}" rx="5" fill="#047857">
                            <title>{{ $day['label'] }}: {{ \App\Support\Money\MoneyFormatter::formatMinor($day['revenue_minor'], $currency) }}</title>
                        </rect>
                        <text x="{{ $x + $barWidth / 2 }}" y="{{ $chartHeight + 16 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $day['label'] }}</text>
                    @endforeach
                    <line x1="0" y1="{{ $chartHeight }}" x2="{{ $chartWidth }}" y2="{{ $chartHeight }}" stroke="#e2e8f0" stroke-width="1"/>
                </svg>
            @empty
                <p class="mt-5 text-sm leading-6 text-slate-500">{{ __('No collected revenue in the last 14 days yet.') }}</p>
            @endforelse

            @if (! empty($stats['top_stores']))
                <h3 class="mt-6 text-sm font-bold text-slate-950">{{ __('Top stores by collected revenue (14 days)') }}</h3>
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($stats['top_stores'] as $store)
                        <li wire:key="top-store-{{ $store['slug'] }}-{{ $store['currency'] }}" class="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <a href="{{ route('store.show', ['slug' => $store['slug']]) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $store['name'] }}</a>
                            <span class="text-slate-500">{{ $store['orders'] }} {{ __(Str::plural('order', $store['orders'])) }} · <span class="font-bold text-slate-950">{{ \App\Support\Money\MoneyFormatter::formatMinor($store['revenue_minor'], $store['currency']) }}</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Recent orders') }}</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">{{ __('All orders') }}</a>
            </div>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($recentOrders as $order)
                    <li wire:key="recent-order-{{ $order->getKey() }}" class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.orders.show', ['order' => $order->public_id]) }}" class="text-sm font-semibold text-slate-900 hover:text-brand-700">{{ $order->reference() }}</a>
                            <p class="truncate text-xs text-slate-500">{{ $order->vendor->name }} · {{ $order->user->name }} · {{ $order->created_at->translatedFormat('M j, Y') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-bold text-slate-950">{{ $order->formattedTotal() }}</span>
                            <x-order-status-badge :status="$order->status" />
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">{{ __('No orders yet.') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Recent vendors') }}</h2>
                <a href="{{ route('admin.vendors.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">{{ __('All vendors') }}</a>
            </div>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($recentVendors as $vendor)
                    <li wire:key="recent-vendor-{{ $vendor->getKey() }}" class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $vendor->name }}</p>
                            <p class="truncate text-xs text-slate-500">shop/{{ $vendor->slug }} · {{ $vendor->products_count }} {{ __(Str::plural('product', $vendor->products_count)) }} · {{ $vendor->created_at->translatedFormat('M j, Y') }}</p>
                        </div>
                        <span @class([
                            'inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700' => $vendor->status->value === 'active',
                            'bg-amber-50 text-amber-700' => $vendor->status->value === 'pending',
                            'bg-red-50 text-red-700' => in_array($vendor->status->value, ['suspended', 'rejected'], true),
                        ])>{{ $vendor->status->label() }}</span>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">{{ __('No vendors yet.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
