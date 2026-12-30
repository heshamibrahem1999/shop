<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="text-sm font-semibold text-orange-600">Administration</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Marketplace overview</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Vendors</p>
            <p class="mt-3 text-3xl font-bold text-slate-950">{{ $vendorsTotal }}</p>
            <ul class="mt-3 space-y-1 text-xs text-slate-500">
                @foreach ($vendorStatuses as $status)
                    <li class="flex justify-between"><span>{{ $status->label() }}</span><span class="font-semibold text-slate-700">{{ $vendorCounts[$status->value] ?? 0 }}</span></li>
                @endforeach
            </ul>
            @if (($vendorCounts['pending'] ?? 0) > 0)
                <a href="{{ route('admin.vendors.index', ['status' => 'pending']) }}" class="mt-4 inline-flex text-sm font-semibold text-orange-600 hover:text-orange-700">Review pending stores →</a>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Products</p>
            <p class="mt-3 text-3xl font-bold text-slate-950">{{ $productsTotal }}</p>
            <ul class="mt-3 space-y-1 text-xs text-slate-500">
                @foreach ($productStatuses as $status)
                    <li class="flex justify-between"><span>{{ $status->label() }}</span><span class="font-semibold text-slate-700">{{ $productCounts[$status->value] ?? 0 }}</span></li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Orders</p>
            <p class="mt-3 text-3xl font-bold text-slate-950">{{ $ordersTotal }}</p>
            <ul class="mt-3 space-y-1 text-xs text-slate-500">
                @foreach ($orderStatuses as $status)
                    <li class="flex justify-between"><span>{{ $status->label() }}</span><span class="font-semibold text-slate-700">{{ $orderCounts[$status->value] ?? 0 }}</span></li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Revenue collected</p>
            @forelse ($revenueByCurrency as $currency => $minor)
                <p class="mt-3 text-2xl font-bold text-slate-950">{{ \App\Support\Money\MoneyFormatter::formatMinor((int) $minor, $currency) }}</p>
            @empty
                <p class="mt-3 text-2xl font-bold text-slate-950">—</p>
            @endforelse
            <p class="mt-3 text-xs leading-5 text-slate-500">Delivered or paid orders, by currency. {{ $usersTotal }} registered {{ Str::plural('account', $usersTotal) }}.</p>
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-950">Recent orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-orange-600 hover:text-orange-700">All orders</a>
            </div>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($recentOrders as $order)
                    <li wire:key="recent-order-{{ $order->getKey() }}" class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.orders.show', ['order' => $order->public_id]) }}" class="text-sm font-semibold text-slate-900 hover:text-orange-600">{{ $order->reference() }}</a>
                            <p class="truncate text-xs text-slate-500">{{ $order->vendor->name }} · {{ $order->user->name }} · {{ $order->created_at->format('M j, Y') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-bold text-slate-950">{{ $order->formattedTotal() }}</span>
                            <x-order-status-badge :status="$order->status" />
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">No orders yet.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-950">Recent vendors</h2>
                <a href="{{ route('admin.vendors.index') }}" class="text-sm font-semibold text-orange-600 hover:text-orange-700">All vendors</a>
            </div>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($recentVendors as $vendor)
                    <li wire:key="recent-vendor-{{ $vendor->getKey() }}" class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $vendor->name }}</p>
                            <p class="truncate text-xs text-slate-500">shop/{{ $vendor->slug }} · {{ $vendor->products_count }} {{ Str::plural('product', $vendor->products_count) }} · {{ $vendor->created_at->format('M j, Y') }}</p>
                        </div>
                        <span @class([
                            'inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700' => $vendor->status->value === 'active',
                            'bg-amber-50 text-amber-700' => $vendor->status->value === 'pending',
                            'bg-red-50 text-red-700' => in_array($vendor->status->value, ['suspended', 'rejected'], true),
                        ])>{{ $vendor->status->label() }}</span>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">No vendors yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
