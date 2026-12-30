@extends('layouts.storefront')

@section('title', __(':name — Shop', ['name' => $vendor->name]))

@section('content')
<header class="shop-header-wrap">
    <div class="shop-header">
        <x-storefront.logo class="shop-header__logo" />
        <nav class="shop-nav" aria-label="{{ __('Main navigation') }}">
            <a class="shop-nav__item" href="{{ route('home') }}"><span>{{ __('Home') }}</span></a>
            <a class="shop-nav__item" href="{{ route('products.index') }}"><span>{{ __('Products') }}</span></a>
            <a class="shop-nav__item" href="{{ route('products.index', ['deals' => 1]) }}"><span>{{ __('Deals') }}</span></a>
            <a class="shop-nav__item" href="{{ route('wishlist.index') }}"><span>{{ __('Saved') }}</span></a>
            <a class="shop-nav__item" href="{{ route('compare.index') }}"><span>{{ __('Compare') }}</span></a>
            <a class="shop-nav__item" href="{{ route('cart.index') }}"><span>{{ __('Cart') }} ({{ app(\App\Application\Ordering\CartService::class)->count() }})</span></a>
            @auth
                @if (auth()->user()->isSeller())
                    <a class="shop-nav__item" href="{{ route('vendor.index') }}"><span>{{ __('My stores') }}</span></a>
                @else
                    <a class="shop-nav__item" href="{{ route('orders.index') }}"><span>{{ __('My orders') }}</span></a>
                @endif
            @else
                <a class="shop-nav__item" href="{{ route('login') }}"><span>{{ __('Sign in') }}</span></a>
            @endauth
        </nav>
        <x-locale-switcher />
    </div>
</header>

<main id="main-content" class="shop-main">
    <div class="shop-container">
        <section class="mt-6 overflow-hidden rounded-3xl text-white shadow-[0_18px_50px_rgba(2,44,34,0.25)]" style="background:linear-gradient(120deg,#022c22,#065f46 60%,#047857)" aria-labelledby="store-title">
            <div class="flex flex-wrap items-center gap-5 p-6 sm:p-10">
                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-3xl bg-white/10 text-3xl font-extrabold" aria-hidden="true">{{ mb_strtoupper(mb_substr($vendor->name, 0, 1)) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-extrabold tracking-[0.18em] text-brand-200 uppercase">{{ __('Verified store') }}</p>
                    <h1 id="store-title" class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $vendor->name }}</h1>
                    <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-brand-50/90">
                        <span>{{ $vendor->products_count }} {{ __(Str::plural('product', $vendor->products_count)) }} on sale</span>
                        @if ($ratingAverage !== null)
                            <span>★ {{ number_format($ratingAverage, 1) }} from {{ $ratingCount }} {{ __(Str::plural('review', $ratingCount)) }}</span>
                        @else
                            <span>{{ __('No reviews yet') }}</span>
                        @endif
                        @if ($vendor->email)<span>{{ $vendor->email }}</span>@endif
                        @if ($vendor->phone)<span>{{ $vendor->phone }}</span>@endif
                    </p>
                </div>
                <form method="GET" action="{{ route('store.show', ['slug' => $vendor->slug]) }}" role="search" class="flex w-full gap-2 sm:w-auto">
                    <label class="sr-only" for="store-search">{{ __('Search this store') }}</label>
                    <input id="store-search" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search this store…') }}"
                        class="w-full rounded-full border border-white/30 bg-white/10 px-4 py-2.5 text-sm text-white outline-none transition placeholder:text-brand-100/70 focus:border-white focus:bg-white/20 sm:w-64">
                    <button type="submit" class="shrink-0 rounded-full bg-accent-400 px-4 py-2.5 text-sm font-bold text-slate-950 transition hover:bg-accent-500">{{ __('Search') }}</button>
                </form>
            </div>
        </section>

        @if ($vendor->isOnVacation())
            <div role="status" class="mt-6 rounded-3xl border border-sky-200 bg-sky-50 p-6">
                <h2 class="text-lg font-bold text-sky-950">{{ __('This store is on a break') }}</h2>
                <p class="mt-1 text-sm leading-6 text-sky-900">
                    {{ $vendor->vacation_message ?: __('The store has paused selling for a while. Products will be back here when it reopens.') }}
                    @if ($vendor->vacation_until)
                        {{ __('Expected back on :date.', ['date' => $vendor->vacation_until->translatedFormat('M j, Y')]) }}
                    @endif
                </p>
            </div>
        @endif

        <section class="shop-section" aria-labelledby="store-products-title">
            <x-storefront.section-heading :title="__('Products from :name', ['name' => $vendor->name])" id="store-products-title" />
            <p class="-mt-2 mb-5 text-sm text-slate-600">
                {{ $products->total() }} {{ __(Str::plural('product', $products->total())) }}
                @if ($search !== '') matching “{{ $search }}” @endif
                — pay cash on delivery.
            </p>

            @if ($products->isEmpty())
                <div class="empty-state">
                    @if ($vendor->isOnVacation())
                        <p class="text-lg font-bold text-slate-950">{{ __('Nothing to order here right now.') }}</p>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('Browse other stores in the meantime — this one will be back.') }}</p>
                        <a href="{{ route('products.index') }}" class="btn btn-primary mt-6">{{ __('Browse all products') }}</a>
                    @else
                        <p class="text-lg font-bold text-slate-950">{{ __('No products here match your search yet.') }}</p>
                        <a href="{{ route('store.show', ['slug' => $vendor->slug]) }}" class="btn btn-primary mt-6">See everything from {{ $vendor->name }}</a>
                    @endif
                </div>
            @else
                <div class="shop-product-grid shop-product-grid--four">
                    @foreach ($products as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->links('pagination::tailwind') }}</div>
            @endif
        </section>

        <section class="shop-section" aria-labelledby="store-reviews-title">
            <x-storefront.section-heading title="{{ __('What buyers say') }}" id="store-reviews-title" />
            @if ($ratingCount === 0)
                <div class="empty-state">
                    <p class="text-lg font-bold text-slate-950">{{ __('No reviews for this store yet.') }}</p>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('Reviews appear here after buyers receive their orders.') }}</p>
                </div>
            @else
                <div class="grid gap-6 lg:grid-cols-[0.7fr_1.3fr]">
                    <section class="card p-6" aria-label="{{ __('Rating summary') }}">
                        <p class="text-5xl font-extrabold tracking-tight text-slate-950">{{ number_format($ratingAverage, 1) }}</p>
                        <p class="mt-1 text-amber-500" aria-label="{{ __('Average rating :rating out of 5', ['rating' => number_format($ratingAverage, 1)]) }}">
                            {{ str_repeat('★', (int) round($ratingAverage)) }}<span class="text-slate-300">{{ str_repeat('★', 5 - (int) round($ratingAverage)) }}</span>
                        </p>
                        <p class="mt-1 text-sm text-slate-500">{{ $ratingCount }} {{ __(Str::plural('review', $ratingCount)) }}</p>
                        <ul class="mt-5 space-y-2 text-sm">
                            @foreach (range(5, 1) as $stars)
                                @php($total = (int) ($ratingDistribution[$stars] ?? 0))
                                <li class="flex items-center gap-3">
                                    <span class="w-8 shrink-0 font-semibold text-slate-700">{{ $stars }} ★</span>
                                    <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                        <span class="block h-full rounded-full bg-accent-400" style="width:{{ $ratingCount > 0 ? round($total / $ratingCount * 100) : 0 }}%"></span>
                                    </span>
                                    <span class="w-8 shrink-0 text-end text-slate-500">{{ $total }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>

                    <section class="overflow-hidden card" aria-label="{{ __('Recent reviews') }}">
                        <ul class="divide-y divide-slate-100">
                            @foreach ($recentReviews as $review)
                                <li class="p-5">
                                    <p class="text-amber-500" aria-label="{{ __('Rated :rating out of 5', ['rating' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $review->rating) }}</span></p>
                                    @if ($review->title)<p class="mt-2 font-semibold text-slate-950">{{ $review->title }}</p>@endif
                                    <p class="mt-1 leading-7 text-slate-600">{{ $review->body }}</p>
                                    <p class="mt-2 text-xs text-slate-400">{{ $review->user->name }} · {{ $review->product->name }} · {{ $review->created_at->translatedFormat('M j, Y') }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>
            @endif
        </section>
    </div>
</main>
@endsection
