<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Orders') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="$set('status', '')" @class([
                'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                'bg-slate-950 text-white' => $status === '',
                'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $status !== '',
            ])>{{ __('All') }}</button>
            @foreach ($statuses as $orderStatus)
                <button type="button" wire:click="$set('status', '{{ $orderStatus->value }}')" @class([
                    'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                    'bg-slate-950 text-white' => $status === $orderStatus->value,
                    'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $status !== $orderStatus->value,
                ])>{{ $orderStatus->label() }} ({{ $counts[$orderStatus->value] ?? 0 }})</button>
            @endforeach
        </div>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search buyer, store or order number') }}"
            class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:ms-auto sm:max-w-xs">
    </div>

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($orders as $order)
                <li wire:key="admin-order-{{ $order->getKey() }}" class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.orders.show', ['order' => $order->public_id]) }}" class="font-semibold text-slate-950 transition hover:text-brand-700">{{ $order->reference() }}</a>
                        <p class="mt-1 text-sm text-slate-500">{{ $order->vendor->name }} · {{ $order->user->name }} ({{ $order->user->email }})</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $order->itemCount() }} {{ __(Str::plural('item', $order->itemCount())) }} · {{ $order->created_at->translatedFormat('M j, Y, g:i a') }} · {{ $order->payment_status === 'paid' ? __('Paid') : __('Pay on delivery') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-bold text-slate-950">{{ $order->formattedTotal() }}</span>
                        <x-order-status-badge :status="$order->status" />
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">{{ __('No orders match this filter.') }}</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $orders->links() }}</div>
</div>
