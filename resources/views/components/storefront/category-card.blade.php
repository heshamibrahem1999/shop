@props(['category'])

<a class="shop-category-card" href="{{ route('products.index', ['category' => $category->slug]) }}" aria-label="{{ __('Explore :name products', ['name' => $category->name]) }}">
    <span class="shop-category-card__image-wrap">
        @if ($category->imageUrl())
            <img loading="lazy" decoding="async" src="{{ $category->imageUrl() }}" alt="" width="400" height="300">
        @endif
    </span>
    <span class="shop-category-card__name">{{ $category->name }}</span>
</a>
