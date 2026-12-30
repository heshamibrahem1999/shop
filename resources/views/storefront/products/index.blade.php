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

            <form method="GET" action="{{ route('products.index') }}" class="mb-6 flex flex-col gap-3 sm:flex-row">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search products…"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100 sm:max-w-sm"
                >
                <select name="category" class="rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @if ($dealsOnly)
                    <input type="hidden" name="deals" value="1">
                @endif
                <button type="submit" class="rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-600">
                    Search
                </button>
                @if ($search !== '' || $categorySlug !== '' || $dealsOnly)
                    <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Clear
                    </a>
                @endif
            </form>

            @if ($products->isEmpty())
                <p class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                    No products match your search yet.
                </p>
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
