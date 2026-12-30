@props([
    'title',
    'href' => null,
    'linkLabel' => 'See all',
    'dark' => false,
    'id' => null,
])

<div {{ $attributes->class(['shop-section-heading', 'shop-section-heading--dark' => $dark]) }}>
    <h2 @if ($id) id="{{ $id }}" @endif>{{ __($title) }}</h2>
    @if ($href)
        <a href="{{ $href }}" class="shop-section-heading__link">
            {{ __($linkLabel) }}
            <span aria-hidden="true">→</span>
        </a>
    @endif
</div>
