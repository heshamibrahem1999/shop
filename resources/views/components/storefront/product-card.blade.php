@props([
    'product',
    'variant' => 'standard',
])

@php($productUrl = route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug]))

<article class="shop-product-card shop-product-card--{{ $variant }}" x-data="{ imageLoaded: false }">
    <a class="shop-product-card__media" href="{{ $productUrl }}" aria-label="View {{ $product->name }}">
        @if ($product->discountPercentage())
            <span class="shop-product-card__discount">-{{ $product->discountPercentage() }}%</span>
        @endif
        <span class="shop-skeleton shop-product-card__skeleton" x-show="!imageLoaded" x-cloak aria-hidden="true"></span>
        @if ($product->imageUrl())
            <img
                src="{{ $product->imageUrl() }}"
                alt="{{ $product->name }}"
                loading="lazy"
                decoding="async"
                x-init="if ($el.complete) imageLoaded = true"
                x-on:load="imageLoaded = true"
                x-on:error="imageLoaded = true"
            >
        @endif
    </a>
    <div class="shop-product-card__details">
        <h3><a href="{{ $productUrl }}">{{ $product->name }}</a></h3>
        <div class="shop-product-card__bottom">
            <div class="shop-product-card__price-group">
                <span class="shop-product-card__price">{{ $product->formattedPrice() }}</span>
                @if ($product->formattedCompareAtPrice())
                    <del class="shop-product-card__old-price">{{ $product->formattedCompareAtPrice() }}</del>
                @endif
                <span class="shop-product-card__rating">{{ $product->vendor->name }}</span>
            </div>
            <button class="shop-icon-button shop-product-card__cart" type="button" aria-label="Add {{ $product->name }} to cart" title="Cart is not available yet" disabled>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.3" fill="currentColor"/><circle cx="18" cy="20" r="1.3" fill="currentColor"/></svg>
            </button>
        </div>
    </div>
</article>
