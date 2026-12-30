@extends('layouts.storefront')

@section('title', 'Shop — Everything you love, all in one place')

@section('content')
<header class="shop-header-wrap">
    <div class="shop-header">
        <x-storefront.logo class="shop-header__logo" />

        <nav class="shop-nav" aria-label="Main navigation">
            <a class="shop-nav__item is-active" href="{{ route('home') }}" aria-current="page">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10Z" fill="currentColor"/></svg>
                <span>Home</span>
            </a>
            <a class="shop-nav__item" href="{{ route('products.index') }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2"/><rect x="14" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2"/><rect x="3" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2"/><rect x="14" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2"/></svg>
                <span>Categories</span>
            </a>
            <a class="shop-nav__item" href="{{ route('products.index', ['deals' => 1]) }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M13.5 2 5 13h6l-.5 9L19 10h-6l.5-8Z" fill="currentColor"/></svg>
                <span>Deals</span>
            </a>
            <span class="shop-nav__item shop-nav__item--disabled" title="Saved items are coming soon" aria-label="Saved items, coming soon">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20.5C7 16.5 3.5 13.3 3.5 9.6A4.6 4.6 0 0 1 8.1 5c1.6 0 3 .8 3.9 2A4.6 4.6 0 0 1 15.9 5a4.6 4.6 0 0 1 4.6 4.6c0 3.7-3.5 6.9-8.5 10.9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                <span>Saved</span>
            </span>
            <a class="shop-nav__item" href="{{ route('cart.index') }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.2 11a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 1.9-1.4L22 8H6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.5" fill="currentColor"/><circle cx="18" cy="20" r="1.5" fill="currentColor"/></svg>
                <span>Cart ({{ app(\App\Application\Ordering\CartService::class)->count() }})</span>
            </a>
            <a class="shop-nav__item" href="{{ auth()->check() && auth()->user()->isSeller() ? route('vendor.index') : (auth()->check() ? route('orders.index') : route('login')) }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/><path d="M4 21a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span>Profile</span>
            </a>
        </nav>

        <div class="shop-header__actions" x-data="shopTheme()" x-init="init()">
            <button type="button" class="shop-theme-toggle" x-on:click="toggle()" :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'" :aria-pressed="dark">
                <svg x-show="!dark" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v2m0 14v2M3 12h2m14 0h2M5.6 5.6 7 7m10 10 1.4 1.4m0-12.8L17 7M7 17l-1.4 1.4M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <svg x-show="dark" x-cloak viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20.5 15.2A8.5 8.5 0 0 1 8.8 3.5 8.5 8.5 0 1 0 20.5 15.2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>
</header>

<main id="main-content" class="shop-main">
    <div class="shop-container">
        <div class="shop-search-strip">
            <form method="GET" action="{{ route('products.index') }}" role="search">
                <label class="sr-only" for="home-search">Search products</label>
                <input id="home-search" type="search" name="q" placeholder="Search products, categories and stores…">
                <button type="submit">Search</button>
            </form>
            <nav class="shop-category-chips" aria-label="Popular categories">
                <a class="is-deals" href="{{ route('products.index', ['deals' => 1]) }}">⚡ Flash deals</a>
                @foreach ($categories->take(5) as $chipCategory)
                    <a href="{{ route('products.index', ['category' => $chipCategory->slug]) }}">{{ $chipCategory->name }}</a>
                @endforeach
            </nav>
        </div>

        <x-storefront.hero-slider :slides="$homepage['heroSlides']" />

        <section id="categories" class="shop-section shop-categories-section" aria-labelledby="categories-title">
            <div class="shop-section-heading shop-section-heading--center">
                <h2 id="categories-title">Discover products across all your favorite categories</h2>
            </div>
            <div class="shop-categories-grid">
                @foreach ($categories as $category)
                    <x-storefront.category-card :category="$category" />
                @endforeach
            </div>
        </section>

        <section id="flash-deals" class="shop-flash-deals" aria-labelledby="flash-deals-title">
            <div class="shop-flash-deals__header">
                <h2 id="flash-deals-title">Flash deals <span aria-hidden="true">⚡</span></h2>
                @if ($flashDeals->isNotEmpty() && $flashDealsEndAt)
                    <span class="shop-flash-deals__timer" role="timer" aria-label="Time left in the soonest flash deal"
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
                        Ends in <strong x-text="remaining"></strong>
                    </span>
                @endif
                <a class="shop-section-heading__link" href="{{ route('products.index', ['deals' => 1]) }}">See all deals <span aria-hidden="true">→</span></a>
            </div>
            @if ($flashDeals->isNotEmpty())
                <div class="shop-flash-deals__products">
                    @foreach ($flashDeals as $product)
                        <x-storefront.product-card :product="$product" variant="deal" />
                    @endforeach
                </div>
            @else
                <p style="color:#fff;opacity:.9;padding:8px 0 18px;">No flash deals are running right now. Check back soon — new time-boxed prices land here.</p>
            @endif
            <div class="shop-flash-deals__dots" aria-hidden="true"><i class="is-active"></i><i></i><i></i></div>
        </section>

        <section id="best-sellers" class="shop-section" aria-labelledby="best-sellers-title">
            <x-storefront.section-heading title="Trending Products" id="best-sellers-title" :href="route('products.index')" />
            <div class="shop-product-grid shop-product-grid--four">
                @foreach ($trendingProducts as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        </section>

        <section id="new-arrivals" class="shop-section" aria-labelledby="new-arrivals-title">
            <x-storefront.section-heading title="New Arrivals" id="new-arrivals-title" :href="route('products.index')" />
            <div class="shop-product-grid shop-product-grid--four">
                @foreach ($newArrivals as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        </section>

        <section id="products" class="shop-section" aria-labelledby="featured-title">
            <x-storefront.section-heading title="Featured Products" id="featured-title" :href="route('products.index')" />
            <div class="shop-product-grid shop-product-grid--three">
                @foreach ($featuredProducts as $product)
                    <x-storefront.product-card :product="$product" variant="featured" />
                @endforeach
            </div>
        </section>

        <section id="vendors" class="shop-section" aria-labelledby="vendors-title">
            <x-storefront.section-heading title="Top Vendors" id="vendors-title" :href="route('products.index')" />
            <div class="shop-vendors-grid">
                @foreach ($vendors as $vendor)
                    <x-storefront.vendor-card :vendor="$vendor" />
                @endforeach
            </div>
        </section>

        <section class="shop-offer-banner" aria-label="Special offers">
            <div class="shop-offer-banner__copy">
                <span class="shop-offer-banner__eyebrow">Shop smarter</span>
                <h2>Special Offers</h2>
                <p>Up to 50% OFF on selected items</p>
                <a class="shop-button shop-button--white" href="{{ route('products.index', ['deals' => 1]) }}">Shop Now <span aria-hidden="true">→</span></a>
            </div>
            <img src="{{ asset('assets/images/catalog/special-offer-visual.webp') }}" alt="Headphones, Shop shopping bag and a gift box" loading="lazy" decoding="async">
        </section>

        <section class="shop-section shop-benefits-section" aria-labelledby="benefits-title">
            <x-storefront.section-heading title="Why Shop With Us" id="benefits-title" />
            <div class="shop-benefits-grid">
                @foreach ($homepage['benefits'] as $benefit)
                    <x-storefront.benefit-card :benefit="$benefit" />
                @endforeach
            </div>
        </section>

        <section class="shop-newsletter" aria-labelledby="newsletter-title" x-data="{ message: '' }">
            <div class="shop-newsletter__copy">
                <h2 id="newsletter-title">Subscribe to Our Newsletter</h2>
                <p>Get the latest deals, new arrivals, and exclusive offers.</p>
            </div>
            <form class="shop-newsletter__form" x-on:submit.prevent="message = 'Newsletter sign-up will be connected when the subscription endpoint is ready.'">
                <label class="sr-only" for="newsletter-email">Email address</label>
                <input id="newsletter-email" type="email" placeholder="Enter your email address" autocomplete="email" required>
                <button type="submit">Subscribe</button>
            </form>
            <p class="shop-newsletter__status" x-text="message" role="status" aria-live="polite"></p>
            <svg class="shop-newsletter__watermark" viewBox="0 0 120 130" fill="none" aria-hidden="true"><path d="M34 48V31a26 26 0 0 1 52 0v17" stroke="currentColor" stroke-width="10"/><path d="M20 48h80l8 75H12l8-75Z" fill="currentColor" opacity=".24"/><path d="M20 48h80l8 75H12l8-75Z" stroke="currentColor" stroke-width="5"/></svg>
        </section>
    </div>
</main>

<footer class="shop-footer">
    <div class="shop-footer__inner">
        <div class="shop-footer__brand">
            <x-storefront.logo />
            <p>Your everyday marketplace<br>for everything you love.</p>
        </div>
        <div class="shop-footer__links" aria-label="Footer navigation">
            <a href="{{ route('products.index') }}">Products</a>
            <a href="{{ route('products.index', ['deals' => 1]) }}">Deals</a>
            <a href="{{ route('register', ['type' => 'seller']) }}">Sell on Shop</a>
            <a href="{{ route('orders.index') }}">My orders</a>
        </div>
        <div class="shop-footer__social" aria-label="Social media links">
            <a href="#instagram" aria-label="Instagram">◎</a>
            <a href="#facebook" aria-label="Facebook">f</a>
            <a href="#tiktok" aria-label="TikTok">♪</a>
            <a href="#youtube" aria-label="YouTube">▶</a>
        </div>
    </div>
    <p class="shop-footer__copyright">© {{ date('Y') }} Shop. All rights reserved.</p>
</footer>
@endsection
