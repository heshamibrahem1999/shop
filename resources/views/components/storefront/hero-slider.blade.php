@props(['slides', 'previewSeconds' => 30276])

<section
    class="shop-hero"
    x-data="shopHeroSlider(@js($slides))"
    x-init="init()"
    x-on:mouseenter="pause()"
    x-on:mouseleave="resume()"
    x-on:focusin="pause()"
    x-on:focusout="if (!$el.contains($event.relatedTarget)) resume()"
    role="region"
    aria-label="{{ __('Featured Shop promotions') }}"
    aria-roledescription="carousel"
>
    <div class="shop-hero__media" aria-hidden="false">
        <template x-for="(slide, index) in slides" :key="slide.image">
            <img
                class="shop-hero__slide-image"
                x-show="activeIndex === index"
                x-transition.opacity.duration.700ms
                :src="slide.image"
                :alt="slide.alt"
                :aria-hidden="activeIndex !== index"
                :fetchpriority="index === 0 ? 'high' : 'auto'"
                :loading="index === 0 ? 'eager' : 'lazy'"
                decoding="async" width="1600" height="900"
            >
        </template>
        <div class="shop-hero__image-shade"></div>
        <div class="shop-hero__image-brand"><x-storefront.logo tone="dark" /></div>
    </div>

    <div class="shop-hero__copy">
        <span class="shop-hero__eyebrow">{{ __('Welcome to Shop') }}</span>
        <h1>{{ __('Everything you') }} <em>{{ __('Love') }}</em><br>{{ __('all in one place') }}</h1>
        <p>{{ __('Discover everyday essentials, inspiring finds and the brands you love.') }}</p>
        <a class="shop-button shop-button--dark" href="#products">
            {{ __('Explore All Products') }}
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <div class="shop-hero__controls" aria-label="{{ __('Hero slide controls') }}">
            <button type="button" class="shop-carousel-arrow shop-carousel-arrow--light" x-on:click="previous()" aria-label="{{ __('Previous promotion') }}">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m12.5 4.5-5 5.5 5 5.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div class="shop-slider-dots" role="group" aria-label="{{ __('Choose a promotion') }}">
                <template x-for="(slide, index) in slides" :key="index">
                    <button type="button" class="shop-slider-dot" :class="{'is-active': activeIndex === index}" x-on:click="goTo(index)" :aria-label="`{{ __('Show promotion') }} ${index + 1}`" :aria-pressed="activeIndex === index"></button>
                </template>
            </div>
            <button type="button" class="shop-carousel-arrow shop-carousel-arrow--light" x-on:click="next()" aria-label="{{ __('Next promotion') }}">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m7.5 4.5 5 5.5-5 5.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>
</section>
