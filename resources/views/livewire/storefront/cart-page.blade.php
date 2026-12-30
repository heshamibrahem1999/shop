<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="text-sm font-semibold text-orange-600">Your cart</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Shopping cart</h1>

    @error('cart')
        <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    @if ($lines->isEmpty())
        <section class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <h2 class="text-lg font-semibold text-slate-950">Your cart is empty</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">Browse products from our stores and add what you like.</p>
            <a href="{{ route('products.index') }}" class="mt-6 inline-flex rounded-xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-orange-600">Browse products</a>
        </section>
    @else
        <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_0.8fr]">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Cart items">
                <ul class="divide-y divide-slate-100">
                    @foreach ($lines as $line)
                        <li wire:key="cart-line-{{ $line->product->getKey() }}" class="flex gap-4 p-5">
                            @if ($line->product->imageUrl())
                                <img src="{{ $line->product->imageUrl() }}" alt="{{ $line->product->name }}" class="h-20 w-20 shrink-0 rounded-xl object-cover">
                            @else
                                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-semibold text-slate-400">No image</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <a href="{{ route('products.show', ['vendorSlug' => $line->product->vendor->slug, 'productSlug' => $line->product->slug]) }}" class="font-semibold text-slate-950 transition hover:text-orange-600">{{ $line->product->name }}</a>
                                        <p class="mt-1 text-sm text-slate-500">Sold by {{ $line->product->vendor->name }} · {{ $line->product->formattedEffectivePrice() }} each</p>
                                    </div>
                                    <p class="font-bold text-slate-950">{{ $line->formattedLineTotal() }}</p>
                                </div>

                                @unless ($line->isAvailable())
                                    <p class="mt-2 text-sm font-medium text-red-700">This product is no longer available. Remove it to continue.</p>
                                @else
                                    @if ($line->exceedsStock())
                                        <p class="mt-2 text-sm font-medium text-red-700">Only {{ $line->product->stock_quantity }} left in stock. Lower the quantity to continue.</p>
                                    @endif
                                @endunless

                                <div class="mt-4 flex flex-wrap items-center gap-3">
                                    <div class="inline-flex items-center rounded-xl border border-slate-200">
                                        <button type="button" wire:click="decrement({{ $line->product->getKey() }})" aria-label="Decrease quantity of {{ $line->product->name }}" class="px-3 py-2 text-slate-600 transition hover:text-slate-950">−</button>
                                        <span class="min-w-8 text-center text-sm font-semibold">{{ $line->quantity }}</span>
                                        <button type="button" wire:click="increment({{ $line->product->getKey() }})" aria-label="Increase quantity of {{ $line->product->name }}" class="px-3 py-2 text-slate-600 transition hover:text-slate-950">+</button>
                                    </div>
                                    <button type="button" wire:click="remove({{ $line->product->getKey() }})" class="text-sm font-semibold text-red-600 transition hover:text-red-700">Remove</button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-label="Cart summary">
                <h2 class="text-lg font-semibold text-slate-950">Summary</h2>
                <dl class="mt-5 space-y-3 text-sm">
                    @foreach ($totalsByCurrency as $currency => $minor)
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Subtotal{{ count($totalsByCurrency) > 1 ? ' ('.$currency.')' : '' }}</dt>
                            <dd class="font-semibold text-slate-950">{{ \App\Support\Money\MoneyFormatter::formatMinor($minor, $currency) }}</dd>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Shipping</dt>
                        <dd class="font-semibold text-emerald-700">Free</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Payment</dt>
                        <dd class="font-semibold text-slate-950">Cash on delivery</dd>
                    </div>
                </dl>
                <p class="mt-4 text-xs leading-5 text-slate-500">Items from different stores become separate orders, one per store.</p>

                @auth
                    <a href="{{ route('checkout.index') }}" class="mt-6 flex w-full items-center justify-center rounded-xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-orange-600">Go to checkout</a>
                @else
                    <a href="{{ route('login') }}" class="mt-6 flex w-full items-center justify-center rounded-xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-orange-600">Sign in to check out</a>
                    <p class="mt-3 text-center text-xs text-slate-500">Your cart is saved and will follow you after signing in.</p>
                @endauth

                <a href="{{ route('products.index') }}" class="mt-3 flex w-full items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Continue shopping</a>
            </aside>
        </div>
    @endif
</div>
