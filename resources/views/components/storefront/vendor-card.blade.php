@props(['vendor'])

<a class="shop-vendor-card" href="#vendors" aria-label="Visit {{ $vendor['name'] }}">
    <img src="{{ asset($vendor['image']) }}" alt="" loading="lazy" decoding="async">
    <span class="shop-vendor-card__details">
        <strong>{{ $vendor['name'] }}</strong>
        <span><span aria-hidden="true">★</span> {{ $vendor['rating'] }} <small>({{ $vendor['reviews'] }})</small></span>
    </span>
    <svg class="shop-vendor-card__verified" viewBox="0 0 20 20" fill="none" aria-label="Verified seller"><path d="m10 1.8 2.2 1.1 2.5-.1 1.2 2.2 2.1 1.4-.4 2.5.7 2.4-1.8 1.8-.7 2.4-2.5.4-2.1 1.4-2.2-1.1-2.5.1-1.2-2.2-2.1-1.4.4-2.5-.7-2.4 1.8-1.8.7-2.4 2.5-.4L10 1.8Z" fill="#08BD4B"/><path d="m6.5 10.1 2.1 2.1 4.8-4.8" stroke="white" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
</a>
