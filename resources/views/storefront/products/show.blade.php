@extends('layouts.storefront')

@section('title', __(':name — Shop', ['name' => $product->name]))

@section('content')
<header class="shop-header-wrap">
    <div class="shop-header">
        <x-storefront.logo class="shop-header__logo" />
        <nav class="shop-nav" aria-label="{{ __('Main navigation') }}">
            <a class="shop-nav__item" href="{{ route('home') }}"><span>{{ __('Home') }}</span></a>
            <a class="shop-nav__item is-active" href="{{ route('products.index') }}" aria-current="page"><span>{{ __('Products') }}</span></a>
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
        <p class="mt-6 text-sm text-slate-500">
            <a href="{{ route('products.index') }}" class="font-medium transition hover:text-slate-900">{{ __('Products') }}</a>
            <span aria-hidden="true"> / </span>
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="font-medium transition hover:text-slate-900">{{ $product->category->name }}</a>
        </p>

        <section class="mt-6 grid gap-8 card p-6 md:grid-cols-2 md:p-8" aria-labelledby="product-title">
            <div>
                @if ($product->imageUrl())
                    <img src="{{ $product->imageUrl('large') }}" @if ($product->imageSrcset()) srcset="{{ $product->imageSrcset() }}" sizes="(max-width: 768px) 100vw, 600px" @endif width="1200" height="1200" alt="{{ $product->name }}" fetchpriority="high" decoding="async" class="aspect-square w-full rounded-3xl bg-slate-50 object-contain p-8">
                @else
                    <span class="flex aspect-square w-full items-center justify-center rounded-2xl bg-slate-100 text-sm font-semibold text-slate-400">{{ __('No image') }}</span>
                @endif
            </div>

            <div>
                <p class="eyebrow">{{ $product->category->name }}</p>
                <h1 id="product-title" class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ $product->name }}</h1>
                <p class="mt-2 text-sm text-slate-500">
                    {{ __('Sold by') }}
                    <a href="{{ route('store.show', ['slug' => $product->vendor->slug]) }}" class="font-semibold text-slate-800 transition hover:text-brand-700">{{ $product->vendor->name }}</a>
                    @if ($product->sku)
                        · SKU {{ $product->sku }}
                    @endif
                </p>

                <p class="mt-6 flex items-baseline gap-3">
                    <span class="text-4xl font-extrabold tracking-tight text-brand-800">{{ $product->formattedEffectivePrice() }}</span>
                    @if ($product->formattedWasPrice())
                        <del class="text-lg text-slate-400">{{ $product->formattedWasPrice() }}</del>
                        <span class="badge badge-deal">-{{ $product->discountPercentage() }}%</span>
                    @endif
                </p>

                @if ($product->reviewsCount() > 0)
                    <p class="mt-3 text-sm font-semibold text-amber-600">
                        ★ {{ number_format($product->averageRating(), 1) }}
                        <span class="font-normal text-slate-500">({{ $product->reviewsCount() }} {{ __(Str::plural('review', $product->reviewsCount())) }})</span>
                    </p>
                @endif

                @if ($product->isFlashDealActive())
                    <p class="mt-3 inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-sm font-semibold text-amber-800">
                        {{ __('Flash deal ends') }} {{ $product->deal_ends_at->translatedFormat('M j, Y, g:i a') }}
                    </p>
                @endif

                <p class="mt-3 text-sm font-medium {{ $product->isInStock() ? 'text-emerald-700' : 'text-red-700' }}">
                    {{ $product->isInStock() ? 'In stock' : 'Out of stock' }}
                </p>

                @if ($product->description)
                    <p class="mt-6 leading-7 text-slate-600">{{ $product->description }}</p>
                @endif

                <livewire:storefront.add-to-cart :product="$product" :key="'add-to-cart-'.$product->public_id" />

                <div class="mt-4 flex flex-wrap gap-3">
                    <livewire:storefront.wishlist-toggle :product="$product" :key="'wishlist-'.$product->public_id" />
                    <livewire:storefront.compare-toggle :product="$product" :key="'compare-'.$product->public_id" />
                </div>

                <ul class="mt-8 grid gap-3 text-sm text-slate-700 sm:grid-cols-3">
                    <li class="rounded-2xl bg-brand-50 px-4 py-3"><strong class="block text-brand-900">{{ __('Cash on delivery') }}</strong>{{ __('Pay when it arrives.') }}</li>
                    <li class="rounded-2xl bg-brand-50 px-4 py-3"><strong class="block text-brand-900">{{ __('Verified store') }}</strong>{{ __('Sold by') }} {{ $product->vendor->name }}.</li>
                    <li class="rounded-2xl bg-brand-50 px-4 py-3"><strong class="block text-brand-900">{{ __('Easy re-order') }}</strong>{{ __('Find it again in your orders.') }}</li>
                </ul>
            </div>
        </section>

        <livewire:storefront.product-reviews :product="$product" :key="'reviews-'.$product->public_id" />

        <livewire:storefront.product-questions :product="$product" :key="'questions-'.$product->public_id" />

        @if ($relatedProducts->isNotEmpty())
            <section class="shop-section" aria-labelledby="related-title">
                <x-storefront.section-heading title="{{ __('You may also like') }}" id="related-title" :href="route('products.index', ['category' => $product->category->slug])" />
                <div class="shop-product-grid shop-product-grid--four">
                    @foreach ($relatedProducts as $relatedProduct)
                        <x-storefront.product-card :product="$relatedProduct" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($recentlyViewedProducts->isNotEmpty())
            <section class="shop-section" aria-labelledby="recently-viewed-title">
                <x-storefront.section-heading title="{{ __('Recently viewed') }}" id="recently-viewed-title" />
                <div class="shop-product-grid shop-product-grid--four">
                    @foreach ($recentlyViewedProducts as $recentProduct)
                        <x-storefront.product-card :product="$recentProduct" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</main>
@endsection
