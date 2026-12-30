<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">{{ __('← :name dashboard', ['name' => $vendor->name]) }}</a>

    <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow">{{ __('Seller workspace') }}</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Sales reports') }}</h1>
            <p class="mt-2 text-sm text-slate-500">Revenue counts delivered or paid orders in {{ $report['currency'] }}. Order counts exclude cancellations.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('vendor.reports.orders.csv', ['vendor' => $vendor->public_id]) }}" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Export orders CSV') }}</a>
            <a href="{{ route('vendor.reports.products.csv', ['vendor' => $vendor->public_id]) }}" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Export products CSV') }}</a>
        </div>
    </div>

    <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Report period') }}">
        @foreach ([['day', 'Last 14 days'], ['week', 'Last 12 weeks'], ['month', 'Last 12 months']] as [$value, $label])
            <button type="button" wire:click="$set('period', '{{ $value }}')" @class([
                'chip',
                'chip-active' => $report['period'] === $value,
            ])>{{ __($label) }}</button>
        @endforeach
    </nav>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <section class="stat-card">
            <p class="stat-card__label">{{ __('Revenue collected') }}</p>
            <p class="stat-card__value">{{ \App\Support\Money\MoneyFormatter::formatMinor($report['revenue_minor'], $report['currency']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Average collected order {{ \App\Support\Money\MoneyFormatter::formatMinor($report['average_order_minor'], $report['currency']) }}</p>
        </section>
        <section class="stat-card">
            <p class="stat-card__label">{{ __('Orders') }}</p>
            <p class="stat-card__value">{{ $report['orders_count'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $report['items_sold'] }} items sold</p>
        </section>
        <section class="stat-card">
            <p class="stat-card__label">{{ __('Delivered rate') }}</p>
            <p class="stat-card__value">{{ number_format($report['delivered_rate'], 1) }}%</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('Share of live orders delivered') }}</p>
        </section>
        <section class="stat-card">
            <p class="stat-card__label">{{ __('Repeat buyers') }}</p>
            <p class="stat-card__value">{{ number_format($report['repeat_buyer_rate'], 1) }}%</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('Cancellation rate') }} {{ number_format($report['cancellation_rate'], 1) }}%</p>
        </section>
    </div>

    <section class="card mt-8 p-6" aria-labelledby="revenue-chart-title">
        <h2 id="revenue-chart-title" class="text-lg font-semibold text-slate-950">Revenue by {{ $report['period'] }}</h2>
        @php($chartWidth = 720)
        @php($chartHeight = 220)
        @php($barCount = max(1, count($report['buckets'])))
        @php($barSlot = $chartWidth / $barCount)
        <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight + 34 }}" class="mt-5 w-full" role="img"
            aria-label="{{ __('Bar chart of collected revenue per :period', ['period' => __($report['period'])]) }}">
            @foreach ($report['buckets'] as $index => $bucket)
                @php($barHeight = $maxRevenue > 0 ? max(2, (int) round($bucket['revenue_minor'] / $maxRevenue * $chartHeight)) : 2)
                @php($x = $index * $barSlot + $barSlot * 0.18)
                @php($barWidth = $barSlot * 0.64)
                <rect x="{{ $x }}" y="{{ $chartHeight - $barHeight }}" width="{{ $barWidth }}" height="{{ $barHeight }}" rx="5" fill="#047857">
                    <title>{{ $bucket['label'] }}: {{ \App\Support\Money\MoneyFormatter::formatMinor($bucket['revenue_minor'], $report['currency']) }}, {{ $bucket['orders'] }} orders</title>
                </rect>
                <text x="{{ $x + $barWidth / 2 }}" y="{{ $chartHeight + 16 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $bucket['label'] }}</text>
                <text x="{{ $x + $barWidth / 2 }}" y="{{ $chartHeight + 30 }}" text-anchor="middle" font-size="10" font-weight="700" fill="#334155">{{ $bucket['orders'] }}</text>
            @endforeach
            <line x1="0" y1="{{ $chartHeight }}" x2="{{ $chartWidth }}" y2="{{ $chartHeight }}" stroke="#e2e8f0" stroke-width="1"/>
        </svg>
        <p class="mt-2 text-xs text-slate-500">{{ __('Bars show collected revenue; the number under each label is the order count.') }}</p>

        <div class="table-wrap mt-6">
            <table class="table">
                <thead>
                    <tr><th scope="col">{{ __('Period') }}</th><th scope="col">{{ __('Orders') }}</th><th scope="col">{{ __('Revenue collected') }}</th></tr>
                </thead>
                <tbody>
                    @foreach ($report['buckets'] as $bucket)
                        <tr wire:key="bucket-{{ $bucket['label'] }}">
                            <td class="font-semibold text-slate-950">{{ $bucket['label'] }}</td>
                            <td>{{ $bucket['orders'] }}</td>
                            <td>{{ \App\Support\Money\MoneyFormatter::formatMinor($bucket['revenue_minor'], $report['currency']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card mt-8 p-6" aria-labelledby="top-products-title">
        <h2 id="top-products-title" class="text-lg font-semibold text-slate-950">{{ __('Top products') }}</h2>
        @if ($report['top_products']->isEmpty())
            <p class="mt-3 text-sm leading-6 text-slate-500">{{ __('No sales in this window yet. Top sellers will appear here once orders come in.') }}</p>
        @else
            <div class="table-wrap mt-5">
                <table class="table">
                    <thead>
                        <tr><th scope="col">{{ __('Product') }}</th><th scope="col">{{ __('Units sold') }}</th><th scope="col">{{ __('Sales') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($report['top_products'] as $topProduct)
                            <tr wire:key="top-{{ $topProduct->product_name }}">
                                <td class="font-semibold text-slate-950">{{ $topProduct->product_name }}</td>
                                <td>{{ (int) $topProduct->units_sold }}</td>
                                <td>{{ \App\Support\Money\MoneyFormatter::formatMinor((int) $topProduct->revenue_minor, $report['currency']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
