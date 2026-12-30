@extends('layouts.storefront')

@section('title', 'Products — Shop')

@section('content')
<header class="shop-header-wrap">
    <div class="shop-header">
        <x-storefront.logo class="shop-header__logo" />
        <nav class="shop-nav" aria-label="Main navigation">
            <a class="shop-nav__item" href="{{ route('home') }}"><span>Home</span></a>
            <a class="shop-nav__item is-active" href="{{ route('products.index') }}" aria-current="page"><span>Products</span></a>
            <a class="shop-nav__item" href="{{ route('products.index', ['deals' => 1]) }}"><span>Deals</span></a>
            <a class="shop-nav__item" href="{{ route('cart.index') }}"><span>Cart ({{ app(\App\Application\Ordering\CartService::class)->count() }})</span></a>
            @auth
                @if (auth()->user()->isSeller())
                    <a class="shop-nav__item" href="{{ route('vendor.index') }}"><span>My stores</span></a>
                @else
                    <a class="shop-nav__item" href="{{ route('orders.index') }}"><span>My orders</span></a>
                @endif
            @else
                <a class="shop-nav__item" href="{{ route('login') }}"><span>Sign in</span></a>
            @endauth
        </nav>
    </div>
</header>

<main id="main-content" class="shop-main">
    <div class="shop-container">
        <section class="shop-section" aria-labelledby="products-title">
            <x-storefront.section-heading title="Products" id="products-title" />
            <p class="-mt-2 mb-5 text-sm text-slate-600">
                {{ $products->total() }} {{ Str::plural('product', $products->total()) }}
                @if ($dealsOnly) on offer @endif
                @if ($search !== '') matching “{{ $search }}” @endif
                — pay cash on delivery.
            </p>

            <nav class="mb-6 flex flex-wrap gap-2" aria-label="Filter by category">
                <a href="{{ route('products.index', array_filter(['q' => $search, 'deals' => $dealsOnly ? 1 : null])) }}"
                    @class(['chip', 'chip-active' => $categorySlug === ''])>All categories</a>
                @foreach ($categories as $chipCategory)
                    <a href="{{ route('products.index', array_filter(['q' => $search, 'category' => $chipCategory->slug, 'deals' => $dealsOnly ? 1 : null])) }}"
                        @class(['chip', 'chip-active' => $categorySlug === $chipCategory->slug])>{{ $chipCategory->name }}</a>
                @endforeach
                <a href="{{ route('products.index', array_filter(['q' => $search, 'category' => $categorySlug, 'deals' => 1])) }}"
                    @class(['chip', 'chip-active' => $dealsOnly])>⚡ Deals only</a>
            </nav>

            <form method="GET" action="{{ route('products.index') }}" class="mb-6 flex flex-col gap-3 sm:flex-row">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search products…"
                    class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:max-w-sm"
                >
                <select name="category" class="rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @if ($dealsOnly)
                    <input type="hidden" name="deals" value="1">
                @endif
                <button type="submit" class="rounded-full bg-brand-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-800">
                    Search
                </button>
                @if ($search !== '' || $categorySlug !== '' || $dealsOnly)
                    <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Clear
                    </a>
                @endif
            </form>

            @if ($products->isEmpty())
                <div class="empty-state">
                    <p class="text-lg font-bold text-slate-950">No products match your search yet.</p>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">Try a shorter search, another category, or browse the flash deals.</p>
                    <a href="{{ route('products.index', ['deals' => 1]) }}" class="btn btn-primary mt-6">See flash deals</a>
                </div>
            @else
                <div class="shop-product-grid shop-product-grid--four">
                    @foreach ($products as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $products->links() }}
                </div>
            @endif
        </section>
    </div>
</main>
@endsection
