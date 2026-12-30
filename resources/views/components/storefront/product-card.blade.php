@props([
    'product',
    'variant' => 'standard',
])

@php($productUrl = route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug]))

<article class="shop-product-card shop-product-card--{{ $variant }}" x-data="{ imageLoaded: false }">
    <a class="shop-product-card__media" href="{{ $productUrl }}" aria-label="{{ __('View :name', ['name' => $product->name]) }}">
        @if ($product->discountPercentage())
            <span class="shop-product-card__discount">-{{ $product->discountPercentage() }}%</span>
        @endif
        <span class="shop-skeleton shop-product-card__skeleton" x-show="!imageLoaded" x-cloak aria-hidden="true"></span>
        @if ($product->imageUrl())
            <img
                src="{{ $product->imageUrl('card') }}" @if ($product->imageSrcset()) srcset="{{ $product->imageSrcset() }}" sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 300px" @endif width="600" height="600"
                alt="{{ $product->name }}"
                loading="lazy"
                decoding="async"
                x-init="if ($el.complete) imageLoaded = true"
                x-on:load="imageLoaded = true"
                x-on:error="imageLoaded = true"
            >
        @endif
    </a>
    <div class="shop-product-card__actions">
        <livewire:storefront.wishlist-toggle :product="$product" :compact="true" :key="'wishlist-'.$product->public_id" />
        <livewire:storefront.compare-toggle :product="$product" :compact="true" :key="'compare-'.$product->public_id" />
    </div>
    <div class="shop-product-card__details">
        <h3><a href="{{ $productUrl }}">{{ $product->name }}</a></h3>
        <div class="shop-product-card__bottom">
            <div class="shop-product-card__price-group">
                <span class="shop-product-card__price">{{ $product->formattedEffectivePrice() }}</span>
                @if ($product->formattedWasPrice())
                    <del class="shop-product-card__old-price">{{ $product->formattedWasPrice() }}</del>
                @endif
                @if ($product->reviewsCount() > 0)
                    <span class="shop-product-card__rating">★ {{ number_format($product->averageRating(), 1) }} ({{ $product->reviewsCount() }})</span>
                @else
                    <span class="shop-product-card__rating"><a href="{{ route('store.show', ['slug' => $product->vendor->slug]) }}">{{ $product->vendor->name }}</a></span>
                @endif
            </div>
            <livewire:storefront.add-to-cart :product="$product" :compact="true" :key="'add-to-cart-'.$product->public_id" />
        </div>
    </div>
</article>
