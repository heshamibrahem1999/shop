@props(['category'])

<a class="shop-category-card" href="{{ route('products.index', ['category' => $category->slug]) }}" aria-label="Explore {{ $category->name }} products">
    <span class="shop-category-card__image-wrap">
        @if ($category->imageUrl())
            <img loading="lazy" decoding="async" src="{{ $category->imageUrl() }}" alt="" loading="lazy" decoding="async">
        @endif
    </span>
    <span class="shop-category-card__name">{{ $category->name }}</span>
</a>
