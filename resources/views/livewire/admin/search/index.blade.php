<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Search') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 max-w-xl">
        <label for="admin-search" class="label">{{ __('Search users, stores, products and orders') }}</label>
        <input id="admin-search" type="search" wire:model.live.debounce.300ms="q" placeholder="{{ __('Name, email, SKU, phone, order number…') }}" class="input" autofocus>
    </div>

    @if (mb_strlen($search) < 2)
        <section class="empty-state mt-8">
            <p class="text-lg font-bold text-slate-950">{{ __('Type at least two characters.') }}</p>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('Results are grouped by users, stores, products and orders.') }}</p>
        </section>
    @elseif ($users->isEmpty() && $vendors->isEmpty() && $products->isEmpty() && $orders->isEmpty())
        <section class="empty-state mt-8">
            <p class="text-lg font-bold text-slate-950">Nothing matches “{{ $search }}”.</p>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('Try a shorter term or check the spelling.') }}</p>
        </section>
    @else
        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <section class="card p-6" aria-labelledby="search-users-title">
                <h2 id="search-users-title" class="text-lg font-semibold text-slate-950">Users ({{ $users->count() }})</h2>
                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <li wire:key="search-user-{{ $user->getKey() }}" class="py-3 first:pt-0 last:pb-0">
                            <p class="font-semibold text-slate-950">{{ $user->name }}
                                @if ($user->isAdmin()) <span class="badge badge-brand ms-1">{{ __('Admin') }}</span> @endif
                                <span class="badge ms-1 bg-slate-100 text-slate-600">{{ ucfirst($user->account_type->value) }}</span>
                            </p>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $user->email }} · joined {{ $user->created_at->translatedFormat('M j, Y') }}</p>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">{{ __('No matching users.') }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-6" aria-labelledby="search-vendors-title">
                <h2 id="search-vendors-title" class="text-lg font-semibold text-slate-950">Stores ({{ $vendors->count() }})</h2>
                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($vendors as $vendor)
                        <li wire:key="search-vendor-{{ $vendor->public_id }}" class="py-3 first:pt-0 last:pb-0">
                            <p class="font-semibold text-slate-950">
                                <a href="{{ route('admin.vendors.index', ['search' => $vendor->slug]) }}" class="transition hover:text-brand-700">{{ $vendor->name }}</a>
                                <span class="badge badge-brand ms-1">{{ $vendor->status->label() }}</span>
                            </p>
                            <p class="mt-0.5 text-sm text-slate-500">shop/{{ $vendor->slug }} · {{ $vendor->products_count }} products · {{ $vendor->orders_count }} orders</p>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">{{ __('No matching stores.') }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-6" aria-labelledby="search-products-title">
                <h2 id="search-products-title" class="text-lg font-semibold text-slate-950">Products ({{ $products->count() }})</h2>
                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <li wire:key="search-product-{{ $product->public_id }}" class="py-3 first:pt-0 last:pb-0">
                            <p class="font-semibold text-slate-950">
                                <a href="{{ route('admin.products.index', ['search' => $product->sku ?: $product->name]) }}" class="transition hover:text-brand-700">{{ $product->name }}</a>
                                <span class="badge badge-brand ms-1">{{ $product->status->label() }}</span>
                            </p>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $product->vendor->name }}@if ($product->sku) · SKU {{ $product->sku }}@endif · {{ $product->formattedEffectivePrice() }} · {{ $product->stock_quantity }} {{ __('in stock') }}</p>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">{{ __('No matching products.') }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-6" aria-labelledby="search-orders-title">
                <h2 id="search-orders-title" class="text-lg font-semibold text-slate-950">Orders ({{ $orders->count() }})</h2>
                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        <li wire:key="search-order-{{ $order->public_id }}" class="py-3 first:pt-0 last:pb-0">
                            <p class="font-semibold text-slate-950">
                                <a href="{{ route('admin.orders.show', ['order' => $order->public_id]) }}" class="transition hover:text-brand-700">{{ __('Order') }} {{ $order->reference() }}</a>
                                <x-order-status-badge :status="$order->status" />
                            </p>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $order->user->name }} · {{ $order->vendor->name }} · {{ $order->formattedTotal() }} · {{ $order->created_at->translatedFormat('M j, Y') }}</p>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">{{ __('No matching orders.') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    @endif
</div>
