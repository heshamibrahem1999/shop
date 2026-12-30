<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="text-sm font-semibold text-orange-600">Checkout</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Delivery and payment</h1>

    @error('checkout')
        <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror
    @error('cart')
        <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <form wire:submit="placeOrder" class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_0.8fr]">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-950">Delivery address</h2>

                @if ($addresses->isNotEmpty())
                    <div class="mt-5 space-y-3">
                        @foreach ($addresses as $address)
                            <label wire:key="address-{{ $address->getKey() }}" @class([
                                'flex cursor-pointer gap-3 rounded-2xl border-2 p-4 transition',
                                'border-orange-500 bg-orange-50' => ! $use_new_address && $address_id === $address->getKey(),
                                'border-slate-200 hover:border-slate-300' => $use_new_address || $address_id !== $address->getKey(),
                            ])>
                                <input type="radio" wire:model.live="address_id" value="{{ $address->getKey() }}"
                                    wire:click="$set('use_new_address', false)" class="mt-1 text-orange-500 focus:ring-orange-500">
                                <span class="text-sm leading-6">
                                    <span class="font-semibold text-slate-950">{{ $address->recipient_name }}</span>
                                    @if ($address->is_default_shipping)
                                        <span class="ml-2 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Default</span>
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
                        <input type="checkbox" wire:model.live="use_new_address" class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                        Deliver to a new address
                    </label>
                @endif

                @if ($use_new_address)
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="recipient_name" class="mb-1.5 block text-sm font-medium text-slate-700">Recipient name</label>
                            <input id="recipient_name" type="text" wire:model="recipient_name" autocomplete="name" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                            @error('recipient_name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">Phone</label>
                            <input id="phone" type="tel" wire:model="phone" autocomplete="tel" required placeholder="+20…"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                            @error('phone') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line_1" class="mb-1.5 block text-sm font-medium text-slate-700">Address</label>
                            <input id="address_line_1" type="text" wire:model="address_line_1" autocomplete="street-address" required placeholder="Street, building, apartment"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                            @error('address_line_1') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line_2" class="mb-1.5 block text-sm font-medium text-slate-700">Address details <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="address_line_2" type="text" wire:model="address_line_2"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                            @error('address_line_2') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="city" class="mb-1.5 block text-sm font-medium text-slate-700">City</label>
                            <input id="city" type="text" wire:model="city" autocomplete="address-level2" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                            @error('city') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="state" class="mb-1.5 block text-sm font-medium text-slate-700">Governorate / state <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="state" type="text" wire:model="state" autocomplete="address-level1"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                            @error('state') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="postal_code" class="mb-1.5 block text-sm font-medium text-slate-700">Postal code <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="postal_code" type="text" wire:model="postal_code" autocomplete="postal-code"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                            @error('postal_code') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="country_code" class="mb-1.5 block text-sm font-medium text-slate-700">Country code</label>
                            <input id="country_code" type="text" wire:model="country_code" maxlength="2" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm uppercase outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                            @error('country_code') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="mt-5 flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model="save_address" class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                        Save this address for next time
                    </label>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-950">Payment</h2>
                <label class="mt-5 flex cursor-pointer gap-3 rounded-2xl border-2 border-orange-500 bg-orange-50 p-4">
                    <input type="radio" wire:model="payment_method" value="cash_on_delivery" class="mt-1 text-orange-500 focus:ring-orange-500">
                    <span class="text-sm leading-6">
                        <span class="font-semibold text-slate-950">Cash on delivery</span>
                        <span class="block text-slate-600">Pay in cash when your order arrives. No card needed.</span>
                    </span>
                </label>
                @error('payment_method') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror

                <div class="mt-5">
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">Order notes <span class="font-normal text-slate-400">(optional)</span></label>
                    <textarea id="notes" wire:model="notes" rows="3" placeholder="Anything the store should know?"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"></textarea>
                    @error('notes') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-label="Order summary">
            <h2 class="text-lg font-semibold text-slate-950">Order summary</h2>
            <ul class="mt-5 space-y-4 text-sm">
                @foreach ($lines as $line)
                    <li wire:key="checkout-line-{{ $line->product->getKey() }}" class="flex items-start justify-between gap-3">
                        <span>
                            <span class="font-medium text-slate-900">{{ $line->product->name }}</span>
                            <span class="block text-slate-500">{{ $line->product->vendor->name }} · × {{ $line->quantity }}</span>
                        </span>
                        <span class="font-semibold text-slate-950">{{ $line->formattedLineTotal() }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6 border-t border-slate-100 pt-5">
                <label for="coupon_code" class="mb-1.5 block text-sm font-medium text-slate-700">Coupon code <span class="font-normal text-slate-400">(optional)</span></label>
                @if ($applied_coupon_code && $couponPreview)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm">
                        <span class="font-semibold text-emerald-800">{{ $couponPreview['code'] }} applied</span>
                        <button type="button" wire:click="removeCoupon" class="font-semibold text-emerald-700 transition hover:text-emerald-900">Remove</button>
                    </div>
                @else
                    <div class="flex gap-2">
                        <input id="coupon_code" type="text" wire:model="coupon_code" placeholder="e.g. WELCOME10" autocomplete="off"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                        <button type="button" wire:click="applyCoupon"
                            class="shrink-0 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Apply</button>
                    </div>
                @endif
                @error('coupon_code') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                @if ($couponPreviewError)
                    <p class="mt-1.5 text-sm text-red-600">{{ $couponPreviewError }}</p>
                @endif
            </div>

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
                    <div class="flex items-center justify-between">
                        <dt class="font-semibold text-slate-950">Total{{ count($totalsByCurrency) > 1 ? ' ('.$currency.')' : '' }}</dt>
                        <dd class="text-base font-bold text-slate-950">{{ \App\Support\Money\MoneyFormatter::formatMinor($minor - ($couponPreview && $couponPreview['currency'] === $currency ? $couponPreview['discount_minor'] : 0), $currency) }}</dd>
                    </div>
                @endforeach
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Shipping</dt>
                    <dd class="font-semibold text-emerald-700">Free</dd>
                </div>
            </dl>
            <p class="mt-4 text-xs leading-5 text-slate-500">Items from different stores become separate orders, one per store. You pay each store on delivery.</p>

            <button type="submit" wire:loading.attr="disabled"
                class="mt-6 flex w-full items-center justify-center rounded-xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="placeOrder">Place order</span>
                <span wire:loading wire:target="placeOrder">Placing order…</span>
            </button>
            <a href="{{ route('cart.index') }}" class="mt-3 flex w-full items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Back to cart</a>
        </aside>
    </form>
</div>
