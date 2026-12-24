@props(['category'])

<a class="shop-category-card" href="#products" aria-label="Explore {{ $category['name'] }} products">
    <span class="shop-category-card__image-wrap">
        <img src="{{ asset($category['image']) }}" alt="" loading="lazy" decoding="async">
    </span>
    <span class="shop-category-card__name">{{ $category['name'] }}</span>
</a>
