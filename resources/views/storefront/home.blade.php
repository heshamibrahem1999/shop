@extends('layouts.storefront')

@section('title', __('Shop — Everything you love, all in one place'))

@section('content')
<main id="main-content" class="shop-main">
    <div class="shop-container mt-6">
        <x-storefront.hero-slider :slides="$homepage['heroSlides']" />

        <section id="categories" class="shop-section shop-categories-section" aria-labelledby="categories-title">
            <div class="shop-section-heading shop-section-heading--center">
                <h2 id="categories-title">{{ __('Discover products across all your favorite categories') }}</h2>
            </div>
            <div class="shop-categories-grid">
                @foreach ($categories as $category)
                    <x-storefront.category-card :category="$category" />
                @endforeach
            </div>
        </section>

        <section id="flash-deals" class="shop-flash-deals" aria-labelledby="flash-deals-title">
            <div class="shop-flash-deals__header">
                <h2 id="flash-deals-title">{{ __('Flash deals') }} <span aria-hidden="true">⚡</span></h2>
                @if ($flashDeals->isNotEmpty() && $flashDealsEndAt)
                    <span class="shop-flash-deals__timer" role="timer" aria-label="{{ __('Time left in the soonest flash deal') }}"
                        x-data="{
                            endsAt: {{ $flashDealsEndAt->getTimestamp() * 1000 }},
                            remaining: '',
                            tick() {
                                const diff = Math.max(0, this.endsAt - Date.now());
                                const hours = Math.floor(diff / 3600000);
                                const minutes = Math.floor((diff % 3600000) / 60000);
                                const seconds = Math.floor((diff % 60000) / 1000);
                                this.remaining = String(hours).padStart(2, '0') + ':' + String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
                            }
                        }"
                        x-init="tick(); setInterval(() => tick(), 1000)">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        {{ __('Ends in') }} <strong x-text="remaining"></strong>
                    </span>
                @endif
                <a class="shop-section-heading__link" href="{{ route('products.index', ['deals' => 1]) }}">{{ __('See all deals') }} <span aria-hidden="true">→</span></a>
            </div>
            @if ($flashDeals->isNotEmpty())
                <div class="shop-flash-deals__products">
                    @foreach ($flashDeals as $product)
                        <x-storefront.product-card :product="$product" variant="deal" />
                    @endforeach
                </div>
            @else
                <p style="color:#fff;opacity:.9;padding:8px 0 18px;">{{ __('No flash deals are running right now. Check back soon — new time-boxed prices land here.') }}</p>
            @endif
            <div class="shop-flash-deals__dots" aria-hidden="true"><i class="is-active"></i><i></i><i></i></div>
        </section>

        <section id="best-sellers" class="shop-section" aria-labelledby="best-sellers-title">
            <x-storefront.section-heading title="{{ __('Trending Products') }}" id="best-sellers-title" :href="route('products.index')" />
            <div class="shop-product-grid shop-product-grid--four">
                @foreach ($trendingProducts as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        </section>

        <section id="new-arrivals" class="shop-section" aria-labelledby="new-arrivals-title">
            <x-storefront.section-heading title="{{ __('New Arrivals') }}" id="new-arrivals-title" :href="route('products.index')" />
            <div class="shop-product-grid shop-product-grid--four">
                @foreach ($newArrivals as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        </section>

        <section id="products" class="shop-section" aria-labelledby="featured-title">
            <x-storefront.section-heading title="{{ __('Featured Products') }}" id="featured-title" :href="route('products.index')" />
            <div class="shop-product-grid shop-product-grid--three">
                @foreach ($featuredProducts as $product)
                    <x-storefront.product-card :product="$product" variant="featured" />
                @endforeach
            </div>
        </section>

        @if ($recentlyViewedProducts->isNotEmpty())
            <section id="recently-viewed" class="shop-section" aria-labelledby="recently-viewed-title">
                <x-storefront.section-heading title="{{ __('Recently viewed') }}" id="recently-viewed-title" />
                <div class="shop-product-grid shop-product-grid--four">
                    @foreach ($recentlyViewedProducts as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($recommendedProducts->isNotEmpty())
            <section id="recommended" class="shop-section" aria-labelledby="recommended-title">
                <x-storefront.section-heading title="{{ __('Recommended for you') }}" id="recommended-title" :href="route('products.index')" />
                <div class="shop-product-grid shop-product-grid--four">
                    @foreach ($recommendedProducts as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif

        <section id="vendors" class="shop-section" aria-labelledby="vendors-title">
            <x-storefront.section-heading title="{{ __('Top Vendors') }}" id="vendors-title" :href="route('products.index')" />
            <div class="shop-vendors-grid">
                @foreach ($vendors as $vendor)
                    <x-storefront.vendor-card :vendor="$vendor" />
                @endforeach
            </div>
        </section>

        <section class="shop-offer-banner" aria-label="{{ __('Special offers') }}">
            <div class="shop-offer-banner__copy">
                <span class="shop-offer-banner__eyebrow">{{ __('Shop smarter') }}</span>
                <h2>{{ __('Special Offers') }}</h2>
                <p>{{ __('Up to 50% OFF on selected items') }}</p>
                <a class="shop-button shop-button--white" href="{{ route('products.index', ['deals' => 1]) }}">{{ __('Shop Now') }} <span aria-hidden="true">→</span></a>
            </div>
            <img src="{{ asset('assets/images/catalog/special-offer-visual.webp') }}" alt="{{ __('Headphones, Shop shopping bag and a gift box') }}" loading="lazy" decoding="async">
        </section>

        <section class="shop-section shop-benefits-section" aria-labelledby="benefits-title">
            <x-storefront.section-heading title="{{ __('Why Shop With Us') }}" id="benefits-title" />
            <div class="shop-benefits-grid">
                @foreach ($homepage['benefits'] as $benefit)
                    <x-storefront.benefit-card :benefit="$benefit" />
                @endforeach
            </div>
        </section>

        <section class="shop-newsletter" aria-labelledby="newsletter-title" x-data="{ message: '' }">
            <div class="shop-newsletter__copy">
                <h2 id="newsletter-title">{{ __('Subscribe to Our Newsletter') }}</h2>
                <p>{{ __('Get the latest deals, new arrivals, and exclusive offers.') }}</p>
            </div>
            <form class="shop-newsletter__form" x-on:submit.prevent="message = 'Newsletter sign-up will be connected when the subscription endpoint is ready.'">
                <label class="sr-only" for="newsletter-email">{{ __('Email address') }}</label>
                <input id="newsletter-email" type="email" placeholder="{{ __('Enter your email address') }}" autocomplete="email" required>
                <button type="submit">{{ __('Subscribe') }}</button>
            </form>
            <p class="shop-newsletter__status" x-text="message" role="status" aria-live="polite"></p>
            <svg class="shop-newsletter__watermark" viewBox="0 0 120 130" fill="none" aria-hidden="true"><path d="M34 48V31a26 26 0 0 1 52 0v17" stroke="currentColor" stroke-width="10"/><path d="M20 48h80l8 75H12l8-75Z" fill="currentColor" opacity=".24"/><path d="M20 48h80l8 75H12l8-75Z" stroke="currentColor" stroke-width="5"/></svg>
        </section>
    </div>
</main>

@endsection
