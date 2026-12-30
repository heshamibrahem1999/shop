<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">← {{ $vendor->name }}</a>

    <div class="mt-6">
        <p class="eyebrow">{{ __('Seller workspace') }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Orders') }}</h1>
        <p class="mt-2 text-sm text-slate-600">Orders buyers placed with {{ $vendor->name }}.</p>
    </div>

    <div class="mt-7 flex flex-wrap gap-2" role="group" aria-label="{{ __('Filter by status') }}">
        <button type="button" wire:click="$set('status', '')"
            @class([
                'rounded-full px-4 py-2 text-sm font-semibold transition',
                'bg-slate-950 text-white' => $status === '',
                'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-slate-950' => $status !== '',
            ])>{{ __('All orders') }}</button>
        @foreach ($statuses as $orderStatus)
            <button type="button" wire:click="$set('status', '{{ $orderStatus->value }}')"
                @class([
                    'rounded-full px-4 py-2 text-sm font-semibold transition',
                    'bg-slate-950 text-white' => $status === $orderStatus->value,
                    'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-slate-950' => $status !== $orderStatus->value,
                ])>{{ $orderStatus->label() }} <span class="opacity-60">({{ $counts[$orderStatus->value] ?? 0 }})</span></button>
        @endforeach
    </div>

    @if ($orders->isEmpty())
        <section class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('No orders here yet') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('When buyers order from your store, their orders will appear here for you to confirm and ship.') }}</p>
        </section>
    @else
        <section class="mt-8 overflow-hidden card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-start text-sm">
                    <thead class="border-b border-slate-100 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">{{ __('Order') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Buyer') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Items') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Total') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="px-5 py-3"><span class="sr-only">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($orders as $order)
                            <tr wire:key="vendor-order-{{ $order->public_id }}">
                                <td class="px-5 py-4">
                                    <span class="font-semibold text-slate-950">{{ $order->reference() }}</span>
                                    <span class="block text-slate-500">{{ $order->created_at->translatedFormat('M j, Y') }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-medium text-slate-900">{{ $order->recipient_name }}</span>
                                    <span class="block text-slate-500">{{ $order->city }} · {{ $order->phone }}</span>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $order->itemCount() }}</td>
                                <td class="px-5 py-4 font-semibold text-slate-950">{{ $order->formattedTotal() }}</td>
                                <td class="px-5 py-4"><x-order-status-badge :status="$order->status" /></td>
                                <td class="px-5 py-4 text-end">
                                    <a href="{{ route('vendor.orders.show', ['vendor' => $vendor->public_id, 'order' => $order->public_id]) }}" class="font-semibold text-brand-700 transition hover:text-brand-800">{{ __('Open →') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <div class="mt-8">{{ $orders->links() }}</div>
    @endif
</div>
