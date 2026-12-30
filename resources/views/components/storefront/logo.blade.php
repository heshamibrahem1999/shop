@props([
    'class' => '',
    'tone' => 'dark',
])

<a {{ $attributes->merge(['class' => 'shop-logo shop-logo--' . $tone . ' ' . $class]) }} href="{{ route('home') }}" dir="ltr" aria-label="{{ __('Shop homepage') }}">
    <span aria-hidden="true">Sh</span>
    <svg class="shop-logo__bag" viewBox="0 0 30 34" fill="none" aria-hidden="true" focusable="false">
        <path d="M8 11.5V8.8a7 7 0 0 1 14 0v2.7" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        <path d="M5.5 11.5h19l2 19H3.5l2-19Z" fill="#047857"/>
        <path d="M10 16v3M20 16v3" stroke="#087B35" stroke-width="1.8" stroke-linecap="round"/>
    </svg>
    <span aria-hidden="true">p</span>
</a>
