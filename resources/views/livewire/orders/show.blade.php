<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('orders.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">← My orders</a>

    <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-950">Order {{ $order->reference() }}</h1>
            <p class="mt-2 text-sm text-slate-500">From {{ $order->vendor->name }} · placed {{ $order->created_at->format('M j, Y, g:i a') }}</p>
        </div>
        <x-order-status-badge :status="$order->status" />
    </div>

    @error('status')
        <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_0.8fr]">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Order items">
            <ul class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <li wire:key="order-item-{{ $item->getKey() }}" class="flex items-start justify-between gap-3 p-5">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $item->product_name }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $item->formattedUnitPrice() }} × {{ $item->quantity }}@if ($item->product_sku) · SKU {{ $item->product_sku }}@endif</p>
                        </div>
                        <p class="font-bold text-slate-950">{{ $item->formattedLineTotal() }}</p>
                    </li>
                @endforeach
            </ul>
            <dl class="space-y-3 border-t border-slate-100 p-5 text-sm">
                <div class="flex items-center justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-semibold text-slate-950">{{ $order->formattedSubtotal() }}</dd></div>
                @if ((int) $order->discount_minor > 0)
                    <div class="flex items-center justify-between"><dt class="text-emerald-700">Coupon {{ $order->coupon_code }}</dt><dd class="font-semibold text-emerald-700">−{{ $order->formattedDiscount() }}</dd></div>
                @endif
                <div class="flex items-center justify-between"><dt class="text-slate-500">Shipping</dt><dd class="font-semibold text-emerald-700">{{ $order->shipping_minor === 0 ? 'Free' : $order->formattedShipping() }}</dd></div>
                <div class="flex items-center justify-between border-t border-slate-100 pt-3"><dt class="font-semibold text-slate-950">Total</dt><dd class="text-base font-bold text-slate-950">{{ $order->formattedTotal() }}</dd></div>
            </dl>
        </section>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-950">Delivery</h2>
                <address class="mt-4 text-sm not-italic leading-6 text-slate-600">
                    <span class="font-semibold text-slate-950">{{ $order->recipient_name }}</span><br>
                    {{ $order->address_line_1 }}@if ($order->address_line_2), {{ $order->address_line_2 }}@endif<br>
                    {{ $order->city }}@if ($order->state), {{ $order->state }}@endif {{ $order->postal_code }} · {{ $order->country_code }}<br>
                    {{ $order->phone }}
                </address>
                @if ($order->notes)
                    <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm leading-6 text-slate-600">{{ $order->notes }}</p>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-950">Payment</h2>
                <p class="mt-3 text-sm text-slate-600">{{ $order->payment_method->label() }} · {{ $order->payment_status === 'paid' ? 'Paid' : 'Pay on delivery' }}</p>

                @if ($order->status->value === 'pending')
                    <button type="button" wire:click="cancelOrder" wire:confirm="Cancel this order? Its items will return to stock."
                        class="mt-6 flex w-full items-center justify-center rounded-xl border border-red-200 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                        Cancel order
                    </button>
                @elseif ($order->status->value === 'cancelled')
                    <p class="mt-4 text-sm text-slate-500">Cancelled {{ $order->cancelled_at?->format('M j, Y') }}.</p>
                @endif
            </section>
        </div>
    </div>
</div>
