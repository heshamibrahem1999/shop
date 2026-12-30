<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Your account') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('My orders') }}</h1>

    @if ($orders->isEmpty())
        <section class="empty-state mt-10">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('No orders yet') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('When you place an order it will show up here so you can follow it to your door.') }}</p>
            <a href="{{ route('products.index') }}" class="mt-6 inline-flex rounded-full bg-brand-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-800">{{ __('Browse products') }}</a>
        </section>
    @else
        <div class="mt-8 space-y-4">
            @foreach ($orders as $order)
                <article wire:key="order-{{ $order->public_id }}" class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-950">
                                <a href="{{ route('orders.show', ['order' => $order->public_id]) }}" class="transition hover:text-brand-700">{{ __('Order') }} {{ $order->reference() }}</a>
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $order->vendor->name }} · {{ $order->created_at->translatedFormat('M j, Y') }} · {{ $order->itemCount() }} {{ __(Str::plural('item', $order->itemCount())) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-order-status-badge :status="$order->status" />
                            <span class="font-bold text-slate-950">{{ $order->formattedTotal() }}</span>
                        </div>
                    </div>
                    <p class="mt-3 truncate text-sm text-slate-600">
                        {{ $order->items->map(fn ($item) => $item->product_name.' × '.$item->quantity)->join(', ') }}
                    </p>
                    <a href="{{ route('orders.show', ['order' => $order->public_id]) }}" class="mt-4 inline-flex text-sm font-semibold text-brand-700 transition hover:text-brand-800">{{ __('View order →') }}</a>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $orders->links() }}</div>
    @endif

    @if ($recentlyViewedProducts->isNotEmpty())
        <section class="mt-12" aria-labelledby="recently-viewed-title">
            <h2 id="recently-viewed-title" class="text-xl font-extrabold tracking-tight text-slate-950">{{ __('Recently viewed') }}</h2>
            <div class="shop-product-grid shop-product-grid--four mt-4">
                @foreach ($recentlyViewedProducts as $recentProduct)
                    <x-storefront.product-card :product="$recentProduct" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($recommendedProducts->isNotEmpty())
        <section class="mt-12" aria-labelledby="recommended-title">
            <h2 id="recommended-title" class="text-xl font-extrabold tracking-tight text-slate-950">{{ __('Recommended for you') }}</h2>
            <div class="shop-product-grid shop-product-grid--four mt-4">
                @foreach ($recommendedProducts as $recommendedProduct)
                    <x-storefront.product-card :product="$recommendedProduct" />
                @endforeach
            </div>
        </section>
    @endif
</div>
