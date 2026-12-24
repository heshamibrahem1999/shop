@props(['lines' => 2])

<div {{ $attributes->class(['shop-product-card', 'shop-skeleton-card']) }} aria-hidden="true">
    <div class="shop-skeleton shop-skeleton-card__media"></div>
    <div class="shop-skeleton-card__content">
        <div class="shop-skeleton shop-skeleton-card__line"></div>
        @for ($line = 0; $line < $lines; $line++)
            <div class="shop-skeleton shop-skeleton-card__line shop-skeleton-card__line--short"></div>
        @endfor
    </div>
</div>
