<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="text-sm font-semibold text-orange-600">Your account</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">My orders</h1>

    @if ($orders->isEmpty())
        <section class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <h2 class="text-lg font-semibold text-slate-950">No orders yet</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">When you place an order it will show up here so you can follow it to your door.</p>
            <a href="{{ route('products.index') }}" class="mt-6 inline-flex rounded-xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-orange-600">Browse products</a>
        </section>
    @else
        <div class="mt-8 space-y-4">
            @foreach ($orders as $order)
                <article wire:key="order-{{ $order->public_id }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-950">
                                <a href="{{ route('orders.show', ['order' => $order->public_id]) }}" class="transition hover:text-orange-600">Order {{ $order->reference() }}</a>
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $order->vendor->name }} · {{ $order->created_at->format('M j, Y') }} · {{ $order->itemCount() }} {{ Str::plural('item', $order->itemCount()) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-order-status-badge :status="$order->status" />
                            <span class="font-bold text-slate-950">{{ $order->formattedTotal() }}</span>
                        </div>
                    </div>
                    <p class="mt-3 truncate text-sm text-slate-600">
                        {{ $order->items->map(fn ($item) => $item->product_name.' × '.$item->quantity)->join(', ') }}
                    </p>
                    <a href="{{ route('orders.show', ['order' => $order->public_id]) }}" class="mt-4 inline-flex text-sm font-semibold text-orange-600 transition hover:text-orange-700">View order →</a>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $orders->links() }}</div>
    @endif
</div>
