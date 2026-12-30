<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Checkout') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Delivery and payment') }}</h1>

    @error('checkout')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror
    @error('cart')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <form wire:submit="placeOrder" class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_0.8fr]">
        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Delivery address') }}</h2>

                @if ($addresses->isNotEmpty())
                    <div class="mt-5 space-y-3">
                        @foreach ($addresses as $address)
                            <label wire:key="address-{{ $address->getKey() }}" @class([
                                'flex cursor-pointer gap-3 rounded-2xl border-2 p-4 transition',
                                'border-brand-600 bg-brand-50' => ! $use_new_address && $address_id === $address->getKey(),
                                'border-slate-200 hover:border-slate-300' => $use_new_address || $address_id !== $address->getKey(),
                            ])>
                                <input type="radio" wire:model.live="address_id" value="{{ $address->getKey() }}"
                                    wire:click="$set('use_new_address', false)" class="mt-1 text-brand-600 focus:ring-brand-600">
                                <span class="text-sm leading-6">
                                    <span class="font-semibold text-slate-950">{{ $address->recipient_name }}</span>
                                    @if ($address->is_default_shipping)
                                        <span class="ms-2 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">{{ __('Default') }}</span>
                                    @endif
                                    <span class="block text-slate-600">{{ $address->address_line_1 }}@if ($address->address_line_2), {{ $address->address_line_2 }}@endif</span>
                                    <span class="block text-slate-600">{{ $address->city }}@if ($address->state), {{ $address->state }}@endif {{ $address->postal_code }} · {{ $address->country_code }}</span>
                                    <span class="block text-slate-600">{{ $address->phone }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('address_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror

                    <label class="mt-5 flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" wire:model.live="use_new_address" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                        {{ __('Deliver to a new address') }}
                    </label>
                @endif

                @if ($use_new_address)
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="recipient_name" class="label">{{ __('Recipient name') }}</label>
                            <input id="recipient_name" type="text" wire:model="recipient_name" autocomplete="name" required
                                class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                            @error('recipient_name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="label">{{ __('Phone') }}</label>
                            <input id="phone" type="tel" wire:model="phone" autocomplete="tel" required placeholder="+20…"
                                class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line_1" class="label">{{ __('Address') }}</label>
                            <input id="address_line_1" type="text" wire:model="address_line_1" autocomplete="street-address" required placeholder="{{ __('Street, building, apartment') }}"
                                class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                            @error('address_line_1') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line_2" class="label">{{ __('Address details') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                            <input id="address_line_2" type="text" wire:model="address_line_2"
                                class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                            @error('address_line_2') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="city" class="label">{{ __('City') }}</label>
                            <input id="city" type="text" wire:model.live.debounce.500ms="city" autocomplete="address-level2" required
                                class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                            @error('city') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="state" class="label">{{ __('Governorate / state') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                            <input id="state" type="text" wire:model.live.debounce.500ms="state" autocomplete="address-level1"
                                class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                            @error('state') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="postal_code" class="label">{{ __('Postal code') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                            <input id="postal_code" type="text" wire:model="postal_code" autocomplete="postal-code"
                                class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                            @error('postal_code') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="country_code" class="label">{{ __('Country code') }}</label>
                            <input id="country_code" type="text" wire:model="country_code" maxlength="2" required
                                class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm uppercase outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                            @error('country_code') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="mt-5 flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model="save_address" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                        {{ __('Save this address for next time') }}
                    </label>
                @endif
            </section>

            <section class="card p-6">
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Payment') }}</h2>
                <label class="mt-5 flex cursor-pointer gap-3 rounded-2xl border-2 border-brand-600 bg-brand-50 p-4">
                    <input type="radio" wire:model="payment_method" value="cash_on_delivery" class="mt-1 text-brand-600 focus:ring-brand-600">
                    <span class="text-sm leading-6">
                        <span class="font-semibold text-slate-950">{{ __('Cash on delivery') }}</span>
                        <span class="block text-slate-600">{{ __('Pay in cash when your order arrives. No card needed.') }}</span>
                    </span>
                </label>
                @error('payment_method') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror

                <div class="mt-5">
                    <label for="notes" class="label">{{ __('Order notes') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                    <textarea id="notes" wire:model="notes" rows="3" placeholder="{{ __('Anything the store should know?') }}"
                        class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"></textarea>
                    @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>

        <aside class="card h-fit p-6 lg:sticky lg:top-40" aria-label="{{ __('Order summary') }}">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('Order summary') }}</h2>
            <ul class="mt-5 space-y-4 text-sm">
                @foreach ($lines as $line)
                    <li wire:key="checkout-line-{{ $line->key() }}" class="flex items-start justify-between gap-3">
                        <span>
                            <span class="font-medium text-slate-900">{{ $line->product->name }}</span>
                            <span class="block text-slate-500">{{ $line->product->vendor->name }}@if ($line->variantLabel()) · {{ $line->variantLabel() }}@endif · × {{ $line->quantity }}</span>
                        </span>
                        <span class="font-semibold text-slate-950">{{ $line->formattedLineTotal() }}</span>
                    </li>
                @endforeach
            </ul>
            <details class="group mt-6 border-t border-slate-100 pt-4" @if ($applied_coupon_code || $couponPreviewError) open @endif>
                <summary class="cursor-pointer list-none text-sm font-semibold text-brand-800 marker:hidden">{{ __('Have a coupon code?') }}</summary>
                <div class="mt-3">
                <label for="coupon_code" class="label">{{ __('Coupon code') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                @if ($applied_coupon_code && $couponPreview)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm">
                        <span class="font-semibold text-emerald-800">{{ $couponPreview['code'] }} applied</span>
                        <button type="button" wire:click="removeCoupon" class="font-semibold text-emerald-700 transition hover:text-emerald-900">{{ __('Remove') }}</button>
                    </div>
                @else
                    <div class="flex gap-2">
                        <input id="coupon_code" type="text" wire:model="coupon_code" placeholder="{{ __('e.g. WELCOME10') }}" autocomplete="off"
                            class="w-full rounded-2xl border border-slate-300 px-4 py-2.5 text-sm uppercase outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                        <button type="button" wire:click="applyCoupon"
                            class="shrink-0 rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('Apply') }}</button>
                    </div>
                @endif
                @error('coupon_code') <p class="field-error">{{ $message }}</p> @enderror
                @if ($couponPreviewError)
                    <p class="field-error">{{ $couponPreviewError }}</p>
                @endif
                </div>
            </details>

            @if ($loyaltyBalance > 0)
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <label for="loyalty_points" class="label">{{ __('Loyalty points') }}</label>
                    <p class="mb-2 text-xs leading-5 text-slate-500">
                        {{ __('You have :count points. Points can cover up to :percent% of your subtotal.', ['count' => number_format($loyaltyBalance), 'percent' => $loyaltyMaxPercent]) }}
                    </p>
                    <input id="loyalty_points" type="number" min="0" max="{{ $loyaltyBalance }}" wire:model.live.debounce.500ms="loyalty_points"
                        class="w-full rounded-2xl border border-slate-300 px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    @if ($loyaltyUsablePoints > 0)
                        <p class="mt-2 text-sm font-medium text-emerald-700">
                            {{ __('Using :count points', ['count' => number_format($loyaltyUsablePoints)]) }}
                            @if ($loyaltyUsablePoints < $loyalty_points)
                                <span class="text-slate-500">({{ __('capped by your balance and the :percent% limit', ['percent' => $loyaltyMaxPercent]) }})</span>
                            @endif
                        </p>
                    @endif
                    @error('loyalty_points') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            @endif

            <details class="group mt-4 border-t border-slate-100 pt-4" @if ($applied_gift_card_code) open @endif>
                <summary class="cursor-pointer list-none text-sm font-semibold text-brand-800 marker:hidden">{{ __('Have a gift card?') }}</summary>
                <div class="mt-3">
                <label for="gift_card_code" class="label">{{ __('Gift card') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                @if ($applied_gift_card_code && $giftCardPreview)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm">
                        <span class="font-semibold text-emerald-800">
                            {{ $giftCardPreview['code'] }} · {{ __(':amount will be used', ['amount' => \App\Support\Money\MoneyFormatter::formatMinor($giftCardPreview['amount_minor'], $giftCardPreview['currency'])]) }}
                        </span>
                        <button type="button" wire:click="removeGiftCard" class="font-semibold text-emerald-700 transition hover:text-emerald-900">{{ __('Remove') }}</button>
                    </div>
                @else
                    <div class="flex gap-2">
                        <input id="gift_card_code" type="text" wire:model="gift_card_code" placeholder="{{ __('e.g. GIFT-XXXX') }}" autocomplete="off"
                            class="w-full rounded-2xl border border-slate-300 px-4 py-2.5 text-sm uppercase outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                        <button type="button" wire:click="applyGiftCard"
                            class="shrink-0 rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('Apply') }}</button>
                    </div>
                @endif
                @error('gift_card_code') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </details>

            <dl class="mt-6 space-y-3 border-t border-slate-100 pt-5 text-sm">
                @foreach ($totalsByCurrency as $currency => $minor)
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Subtotal{{ count($totalsByCurrency) > 1 ? ' ('.$currency.')' : '' }}</dt>
                        <dd class="font-semibold text-slate-950">{{ \App\Support\Money\MoneyFormatter::formatMinor($minor, $currency) }}</dd>
                    </div>
                    @if ($couponPreview && $couponPreview['currency'] === $currency && $couponPreview['discount_minor'] > 0)
                        <div class="flex items-center justify-between">
                            <dt class="text-emerald-700">Coupon {{ $couponPreview['code'] }}</dt>
                            <dd class="font-semibold text-emerald-700">−{{ \App\Support\Money\MoneyFormatter::formatMinor($couponPreview['discount_minor'], $currency) }}</dd>
                        </div>
                    @endif
                    @if (($loyaltyByCurrency[$currency] ?? 0) > 0)
                        <div class="flex items-center justify-between">
                            <dt class="text-emerald-700">{{ __('Loyalty points') }}</dt>
                            <dd class="font-semibold text-emerald-700">−{{ \App\Support\Money\MoneyFormatter::formatMinor($loyaltyByCurrency[$currency], $currency) }}</dd>
                        </div>
                    @endif
                    @if ($giftCardPreview && $giftCardPreview['currency'] === $currency && $giftCardPreview['amount_minor'] > 0)
                        <div class="flex items-center justify-between">
                            <dt class="text-emerald-700">{{ __('Gift card') }} {{ $giftCardPreview['code'] }}</dt>
                            <dd class="font-semibold text-emerald-700">−{{ \App\Support\Money\MoneyFormatter::formatMinor($giftCardPreview['amount_minor'], $currency) }}</dd>
                        </div>
                    @endif
                    @foreach (collect($shippingPreview)->where('currency', $currency) as $shippingLine)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="min-w-0 text-slate-500">Shipping · {{ $shippingLine['vendor_name'] }}{{ $shippingLine['zone_name'] ? ' ('.$shippingLine['zone_name'].')' : '' }}</dt>
                            <dd class="shrink-0 ps-3 font-semibold {{ $shippingLine['fee_minor'] === 0 ? 'text-emerald-700' : 'text-slate-950' }}">{{ $shippingLine['fee_minor'] === 0 ? 'Free' : \App\Support\Money\MoneyFormatter::formatMinor($shippingLine['fee_minor'], $currency) }}</dd>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between">
                        <dt class="font-semibold text-slate-950">Total{{ count($totalsByCurrency) > 1 ? ' ('.$currency.')' : '' }}</dt>
                        <dd class="text-base font-bold text-slate-950">{{ \App\Support\Money\MoneyFormatter::formatMinor(max(0, $minor - ($couponPreview && $couponPreview['currency'] === $currency ? $couponPreview['discount_minor'] : 0) - ($loyaltyByCurrency[$currency] ?? 0) - ($giftCardPreview && $giftCardPreview['currency'] === $currency ? $giftCardPreview['amount_minor'] : 0) + collect($shippingPreview)->where('currency', $currency)->sum('fee_minor')), $currency) }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-4 text-xs leading-5 text-slate-500">{{ __('Items from different stores become separate orders, one per store. You pay each store on delivery.') }}</p>

            <button type="submit" wire:loading.attr="disabled"
                class="mt-6 flex w-full items-center justify-center rounded-full bg-brand-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="placeOrder">{{ __('Place order') }}</span>
                <span wire:loading wire:target="placeOrder">{{ __('Placing order…') }}</span>
            </button>
            <a href="{{ route('cart.index') }}" class="mt-3 flex w-full items-center justify-center rounded-full border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('Back to cart') }}</a>
        </aside>
    </form>
</div>
