@props([
    'product',
    'variant' => 'standard',
])

<article class="shop-product-card shop-product-card--{{ $variant }}" x-data="{ imageLoaded: false }">
    <a class="shop-product-card__media" href="#product" aria-label="View {{ $product['name'] }}">
        @if (!empty($product['discount']))
            <span class="shop-product-card__discount">{{ $product['discount'] }}</span>
        @endif
        <span class="shop-skeleton shop-product-card__skeleton" x-show="!imageLoaded" x-cloak aria-hidden="true"></span>
        <img
            src="{{ asset($product['image']) }}"
            alt="{{ $product['name'] }}"
            loading="lazy"
            decoding="async"
            x-init="if ($el.complete) imageLoaded = true"
            x-on:load="imageLoaded = true"
            x-on:error="imageLoaded = true"
        >
    </a>
    <div class="shop-product-card__details">
        <h3><a href="#product">{{ $product['name'] }}</a></h3>
        <div class="shop-product-card__bottom">
            <div class="shop-product-card__price-group">
                <span class="shop-product-card__price">{{ $product['price'] }}</span>
                @if (!empty($product['oldPrice']))
                    <del class="shop-product-card__old-price">{{ $product['oldPrice'] }}</del>
                @endif
                @if (!empty($product['rating']))
                    <span class="shop-product-card__rating"><span aria-hidden="true">★</span> {{ $product['rating'] }} <small>({{ $product['reviews'] }})</small></span>
                @endif
            </div>
            <button class="shop-icon-button shop-product-card__cart" type="button" aria-label="Add {{ $product['name'] }} to cart" title="Add to cart" disabled>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.3" fill="currentColor"/><circle cx="18" cy="20" r="1.3" fill="currentColor"/></svg>
            </button>
        </div>
    </div>
</article>
