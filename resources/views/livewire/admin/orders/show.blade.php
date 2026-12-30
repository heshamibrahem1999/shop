<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">{{ __('← Orders') }}</a>

    <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Order') }} {{ $order->reference() }}</h1>
            <p class="mt-2 text-sm text-slate-500">
                {{ $order->vendor->name }} · placed {{ $order->created_at->translatedFormat('M j, Y, g:i a') }}
                by {{ $order->user->name }} ({{ $order->user->email }})
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <x-order-status-badge :status="$order->status" />
            <a href="{{ route('orders.invoice', ['order' => $order->public_id]) }}" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Print invoice') }}</a>
        </div>
    </div>

    @error('status')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_0.8fr]">
        <section class="overflow-hidden card" aria-label="{{ __('Order items') }}">
            <ul class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <li wire:key="admin-order-item-{{ $item->getKey() }}" class="flex items-start justify-between gap-3 p-5">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $item->product_name }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $item->formattedUnitPrice() }} × {{ $item->quantity }}@if ($item->variant_label) · {{ $item->variant_label }}@endif@if ($item->product_sku) · SKU {{ $item->product_sku }}@endif</p>
                        </div>
                        <p class="font-bold text-slate-950">{{ $item->formattedLineTotal() }}</p>
                    </li>
                @endforeach
            </ul>
            <dl class="space-y-3 border-t border-slate-100 p-5 text-sm">
                <div class="flex items-center justify-between"><dt class="text-slate-500">{{ __('Subtotal') }}</dt><dd class="font-semibold text-slate-950">{{ $order->formattedSubtotal() }}</dd></div>
                @if ((int) $order->discount_minor > 0)
                    <div class="flex items-center justify-between"><dt class="text-emerald-700">Coupon {{ $order->coupon_code }}</dt><dd class="font-semibold text-emerald-700">−{{ $order->formattedDiscount() }}</dd></div>
                @endif
                @if ((int) $order->loyalty_discount_minor > 0)
                    <div class="flex items-center justify-between"><dt class="text-emerald-700">{{ __('Loyalty points') }} ({{ $order->loyalty_points }})</dt><dd class="font-semibold text-emerald-700">−{{ $order->formattedLoyaltyDiscount() }}</dd></div>
                @endif
                @if ((int) $order->gift_card_discount_minor > 0)
                    <div class="flex items-center justify-between"><dt class="text-emerald-700">{{ __('Gift card') }} {{ $order->gift_card_code }}</dt><dd class="font-semibold text-emerald-700">−{{ $order->formattedGiftCardDiscount() }}</dd></div>
                @endif
                <div class="flex items-center justify-between"><dt class="text-slate-500">Shipping{{ $order->shipping_zone_name ? ' ('.$order->shipping_zone_name.')' : '' }}</dt><dd class="font-semibold text-emerald-700">{{ $order->shipping_minor === 0 ? 'Free' : $order->formattedShipping() }}</dd></div>
                <div class="flex items-center justify-between border-t border-slate-100 pt-3"><dt class="font-semibold text-slate-950">{{ __('Total') }}</dt><dd class="text-base font-bold text-slate-950">{{ $order->formattedTotal() }}</dd></div>
            </dl>
        </section>

        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Fulfilment') }}</h2>
                <p class="mt-3 text-sm leading-6 text-slate-600">
                    Payment: {{ $order->payment_method->label() }} · {{ $order->payment_status === 'paid' ? 'Paid' : 'Collect on delivery' }}
                </p>
                @if ($order->status->allowedTransitions() !== [])
                    <div class="mt-5 space-y-3">
                        @foreach ($order->status->allowedTransitions() as $next)
                            @if ($next->value === 'cancelled')
                                <button type="button" wire:click="updateStatus('cancelled')" wire:confirm="{{ __('Cancel this order? Its items will return to stock.') }}"
                                    class="flex w-full items-center justify-center rounded-full border border-red-200 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Cancel order') }}</button>
                            @else
                                <button type="button" wire:click="updateStatus('{{ $next->value }}')" wire:confirm="{{ __('Mark this order as :status on behalf of the store?', ['status' => $next->label()]) }}"
                                    class="flex w-full items-center justify-center rounded-full bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Mark as {{ $next->label() }}</button>
                            @endif
                        @endforeach
                    </div>
                @else
                    <p class="mt-4 text-sm text-slate-500">This order is {{ $order->status->label() }} and cannot change state.</p>
                @endif
            </section>

            <section class="card p-6">
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Deliver to') }}</h2>
                <address class="mt-4 text-sm not-italic leading-6 text-slate-600">
                    <span class="font-semibold text-slate-950">{{ $order->recipient_name }}</span><br>
                    {{ $order->address_line_1 }}@if ($order->address_line_2), {{ $order->address_line_2 }}@endif<br>
                    {{ $order->city }}@if ($order->state), {{ $order->state }}@endif {{ $order->postal_code }} · {{ $order->country_code }}<br>
                    {{ $order->phone }}
                </address>
                @if ($order->notes)
                    <p class="mt-4 rounded-2xl bg-slate-50 p-3 text-sm leading-6 text-slate-600">{{ $order->notes }}</p>
                @endif
            </section>
        </div>
    </div>
</div>
