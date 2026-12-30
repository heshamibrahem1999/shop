<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('orders.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">{{ __('← My orders') }}</a>

    <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Order') }} {{ $order->reference() }}</h1>
            <p class="mt-2 text-sm text-slate-500">From {{ $order->vendor->name }} · placed {{ $order->created_at->translatedFormat('M j, Y, g:i a') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <x-order-status-badge :status="$order->status" />
            <a href="{{ route('orders.invoice', ['order' => $order->public_id]) }}" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Print invoice') }}</a>
        </div>
    </div>

    @error('status')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <div class="mt-8">
        <x-order-tracking-timeline :order="$order" />
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_0.8fr]">
        <section class="overflow-hidden card" aria-label="{{ __('Order items') }}">
            <ul class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <li wire:key="order-item-{{ $item->getKey() }}" class="flex items-start justify-between gap-3 p-5">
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
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Delivery') }}</h2>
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

            <section class="card p-6">
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Payment') }}</h2>
                <p class="mt-3 text-sm text-slate-600">{{ $order->payment_method->label() }} · {{ $order->payment_status === 'paid' ? __('Paid') : __('Pay on delivery') }}</p>

                @if ($order->status->value === 'pending')
                    <button type="button" wire:click="cancelOrder" wire:confirm="{{ __('Cancel this order? Its items will return to stock.') }}"
                        class="mt-6 flex w-full items-center justify-center rounded-full border border-red-200 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                        {{ __('Cancel order') }}
                    </button>
                @elseif ($order->status->value === 'cancelled')
                    <p class="mt-4 text-sm text-slate-500">Cancelled {{ $order->cancelled_at?->translatedFormat('M j, Y') }}.</p>
                @endif
            </section>
        </div>
    </div>

    @if ($order->returns->isNotEmpty() || $order->status->value === 'delivered')
        <section class="card mt-6 p-6" aria-labelledby="returns-title">
            <h2 id="returns-title" class="text-lg font-semibold text-slate-950">{{ __('Returns') }}</h2>

            @error('return')
                <div role="alert" class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            @foreach ($order->returns as $return)
                <article wire:key="return-{{ $return->public_id }}" class="mt-4 rounded-2xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <p class="font-semibold text-slate-950">Return {{ $return->reference() }}</p>
                        <span class="badge badge-brand">{{ $return->status->label() }}</span>
                    </div>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        {{ $return->items->map(fn ($item) => $item->product_name.' × '.$item->quantity)->join(', ') }}
                    </p>
                    <p class="mt-1 text-sm text-slate-500">Refund {{ $return->formattedRefundAmount() }} · {{ $return->refundStatusLabel() }}</p>
                    @if ($return->vendor_note)
                        <p class="mt-1 text-sm text-slate-500">Store note: {{ $return->vendor_note }}</p>
                    @endif
                    @if ($return->refund_note)
                        <p class="mt-1 text-sm text-slate-500">Refund note: {{ $return->refund_note }}</p>
                    @endif
                </article>
            @endforeach

            @if ($order->status->value === 'delivered' && collect($returnableQuantities)->sum() > 0)
                <form wire:submit="requestReturn" class="mt-6 border-t border-slate-100 pt-6">
                    <h3 class="font-semibold text-slate-950">{{ __('Request a return') }}</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-500">{{ __('Choose how many of each item you are sending back. The store reviews the request before you return anything.') }}</p>
                    <ul class="mt-4 space-y-3">
                        @foreach ($order->items as $item)
                            @if (($returnableQuantities[$item->getKey()] ?? 0) > 0)
                                <li wire:key="returnable-{{ $item->getKey() }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-slate-50 p-4">
                                    <span class="text-sm">
                                        <span class="font-semibold text-slate-950">{{ $item->product_name }}</span>
                                        <span class="block text-slate-500">{{ $item->formattedUnitPrice() }} each · up to {{ $returnableQuantities[$item->getKey()] }} returnable</span>
                                    </span>
                                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                                        {{ __('Qty') }}
                                        <input type="number" wire:model="return_quantities.{{ $item->getKey() }}" min="0" max="{{ $returnableQuantities[$item->getKey()] }}"
                                            class="w-20 rounded-2xl border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                                    </label>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                    <div class="mt-4">
                        <label for="return_reason" class="label">{{ __('Why are you returning these items?') }}</label>
                        <textarea id="return_reason" wire:model="return_reason" rows="3" required
                            placeholder="Wrong size, arrived damaged, changed my mind…"
                            class="input"></textarea>
                        @error('return_reason') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled" class="btn btn-primary mt-4">{{ __('Request return') }}</button>
                </form>
            @endif
        </section>
    @endif

    @if ($recentlyViewedProducts->isNotEmpty())
        <section class="mt-10" aria-labelledby="recently-viewed-title">
            <h2 id="recently-viewed-title" class="text-xl font-extrabold tracking-tight text-slate-950">{{ __('Recently viewed') }}</h2>
            <div class="shop-product-grid shop-product-grid--four mt-4">
                @foreach ($recentlyViewedProducts as $recentProduct)
                    <x-storefront.product-card :product="$recentProduct" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($recommendedProducts->isNotEmpty())
        <section class="mt-10" aria-labelledby="recommended-title">
            <h2 id="recommended-title" class="text-xl font-extrabold tracking-tight text-slate-950">{{ __('Recommended for you') }}</h2>
            <div class="shop-product-grid shop-product-grid--four mt-4">
                @foreach ($recommendedProducts as $recommendedProduct)
                    <x-storefront.product-card :product="$recommendedProduct" />
                @endforeach
            </div>
        </section>
    @endif
</div>
