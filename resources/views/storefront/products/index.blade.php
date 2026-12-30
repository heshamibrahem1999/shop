@extends('layouts.storefront')

@section('title', __('Products — Shop'))

@section('content')
<header class="shop-header-wrap">
    <div class="shop-header">
        <x-storefront.logo class="shop-header__logo" />
        <nav class="shop-nav" aria-label="{{ __('Main navigation') }}">
            <a class="shop-nav__item" href="{{ route('home') }}"><span>{{ __('Home') }}</span></a>
            <a class="shop-nav__item is-active" href="{{ route('products.index') }}" aria-current="page"><span>{{ __('Products') }}</span></a>
            <a class="shop-nav__item" href="{{ route('products.index', ['deals' => 1]) }}"><span>{{ __('Deals') }}</span></a>
            <a class="shop-nav__item" href="{{ route('wishlist.index') }}"><span>{{ __('Saved') }}</span></a>
            <a class="shop-nav__item" href="{{ route('compare.index') }}"><span>{{ __('Compare') }}</span></a>
            <a class="shop-nav__item" href="{{ route('cart.index') }}"><span>{{ __('Cart') }} ({{ app(\App\Application\Ordering\CartService::class)->count() }})</span></a>
            @auth
                @if (auth()->user()->isSeller())
                    <a class="shop-nav__item" href="{{ route('vendor.index') }}"><span>{{ __('My stores') }}</span></a>
                @else
                    <a class="shop-nav__item" href="{{ route('orders.index') }}"><span>{{ __('My orders') }}</span></a>
                @endif
            @else
                <a class="shop-nav__item" href="{{ route('login') }}"><span>{{ __('Sign in') }}</span></a>
            @endauth
        </nav>
        <x-locale-switcher />
    </div>
</header>

<main id="main-content" class="shop-main">
    <div class="shop-container">
        <section class="shop-section" aria-labelledby="products-title">
            <x-storefront.section-heading title="{{ __('Products') }}" id="products-title" />
            <p class="-mt-2 mb-5 text-sm text-slate-600">
                {{ $products->total() }} {{ __(Str::plural('product', $products->total())) }}
                @if ($dealsOnly) on offer @endif
                @if ($search !== '') matching “{{ $search }}” @endif
                — pay cash on delivery.
            </p>

            @php($activeFilters = array_filter([
                'q' => $search,
                'category' => $categorySlug,
                'vendor' => $vendorSlug,
                'deals' => $dealsOnly ? 1 : null,
                'in_stock' => $inStockOnly ? 1 : null,
                'min_price' => $minPrice !== '' ? $minPrice : null,
                'max_price' => $maxPrice !== '' ? $maxPrice : null,
                'min_rating' => $minRating !== '' ? $minRating : null,
                'sort' => $sort !== 'newest' ? $sort : null,
            ], fn ($value) => $value !== null && $value !== ''))

            <nav class="mb-6 flex flex-wrap gap-2" aria-label="{{ __('Filter by category') }}">
                <a href="{{ route('products.index', array_diff_key($activeFilters, ['category' => true])) }}"
                    @class(['chip', 'chip-active' => $categorySlug === ''])>{{ __('All categories') }}</a>
                @foreach ($categories as $chipCategory)
                    <a href="{{ route('products.index', [...$activeFilters, 'category' => $chipCategory->slug]) }}"
                        @class(['chip', 'chip-active' => $categorySlug === $chipCategory->slug])>{{ $chipCategory->name }}</a>
                @endforeach
                <a href="{{ route('products.index', [...$activeFilters, 'deals' => 1]) }}"
                    @class(['chip', 'chip-active' => $dealsOnly])>{{ __('⚡ Deals only') }}</a>
            </nav>

            <form method="GET" action="{{ route('products.index') }}" class="card mb-6 p-5" aria-label="{{ __('Filter and sort products') }}">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="relative sm:col-span-2" x-data="shopSearchSuggestions('{{ route('search.suggestions') }}')" x-on:click.outside="close()" x-on:keydown.escape="close()">
                        <label for="listing-search" class="label">{{ __('Search') }}</label>
                        <input id="listing-search" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search products, stores…') }}"
                            x-model="query" x-on:input="onInput()" x-on:focus="if (hasResults) open = true" autocomplete="off" aria-autocomplete="list" :aria-expanded="open"
                            class="input">
                        <div x-show="open && hasResults" x-cloak role="listbox" aria-label="{{ __('Search suggestions') }}"
                            class="absolute top-full right-0 left-0 z-50 mt-2 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_18px_50px_rgba(15,45,30,0.16)]">
                            <template x-for="product in products" :key="product.url">
                                <a :href="product.url" role="option" class="flex items-center gap-3 px-4 py-2.5 text-sm transition hover:bg-brand-50">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold text-slate-900" x-text="product.name"></span>
                                        <span class="block truncate text-xs text-slate-500" x-text="product.vendor"></span>
                                    </span>
                                    <span class="font-bold text-brand-800" x-text="product.price"></span>
                                </a>
                            </template>
                            <template x-for="category in categories" :key="category.url">
                                <a :href="category.url" role="option" class="flex items-center gap-3 px-4 py-2.5 text-sm transition hover:bg-brand-50">
                                    <span class="badge badge-brand">{{ __('Category') }}</span>
                                    <span class="font-semibold text-slate-900" x-text="category.name"></span>
                                </a>
                            </template>
                            <template x-for="vendor in vendors" :key="vendor.url">
                                <a :href="vendor.url" role="option" class="flex items-center gap-3 px-4 py-2.5 text-sm transition hover:bg-brand-50">
                                    <span class="badge badge-brand">{{ __('Store') }}</span>
                                    <span class="font-semibold text-slate-900" x-text="vendor.name"></span>
                                </a>
                            </template>
                        </div>
                    </div>
                    <div>
                        <label for="listing-category" class="label">{{ __('Category') }}</label>
                        <select id="listing-category" name="category" class="input">
                            <option value="">{{ __('All categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="listing-vendor" class="label">{{ __('Store') }}</label>
                        <select id="listing-vendor" name="vendor" class="input">
                            <option value="">{{ __('All stores') }}</option>
                            @foreach ($vendors as $vendor)
                                <option value="{{ $vendor->slug }}" @selected($vendorSlug === $vendor->slug)>{{ $vendor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="listing-min-price" class="label">{{ __('Min price') }}</label>
                        <input id="listing-min-price" type="number" name="min_price" value="{{ $minPrice }}" min="0" step="0.01" placeholder="0" class="input">
                    </div>
                    <div>
                        <label for="listing-max-price" class="label">{{ __('Max price') }}</label>
                        <input id="listing-max-price" type="number" name="max_price" value="{{ $maxPrice }}" min="0" step="0.01" placeholder="{{ __('Any') }}" class="input">
                    </div>
                    <div>
                        <label for="listing-min-rating" class="label">{{ __('Minimum rating') }}</label>
                        <select id="listing-min-rating" name="min_rating" class="input">
                            <option value="">{{ __('Any rating') }}</option>
                            @foreach ([4, 3, 2, 1] as $rating)
                                <option value="{{ $rating }}" @selected((string) $minRating === (string) $rating)>{{ $rating }} ★ &amp; up</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="listing-sort" class="label">{{ __('Sort by') }}</label>
                        <select id="listing-sort" name="sort" class="input">
                            <option value="newest" @selected($sort === 'newest')>{{ __('Newest first') }}</option>
                            <option value="price_asc" @selected($sort === 'price_asc')>{{ __('Price: low to high') }}</option>
                            <option value="price_desc" @selected($sort === 'price_desc')>{{ __('Price: high to low') }}</option>
                            <option value="rating" @selected($sort === 'rating')>{{ __('Highest rated') }}</option>
                            <option value="name" @selected($sort === 'name')>{{ __('Name A–Z') }}</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-3">
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="in_stock" value="1" @checked($inStockOnly) class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                        {{ __('In stock only') }}
                    </label>
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="on_sale" value="1" @checked($dealsOnly) class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                        {{ __('On sale only') }}
                    </label>
                    <div class="ms-auto flex gap-2">
                        @if ($activeFilters !== [])
                            <a href="{{ route('products.index') }}" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Clear filters') }}</a>
                        @endif
                        <button type="submit" class="btn btn-primary min-h-10 px-5 py-2">{{ __('Apply') }}</button>
                    </div>
                </div>
            </form>

            @if ($products->isEmpty())
                <div class="empty-state">
                    <p class="text-lg font-bold text-slate-950">{{ __('No products match your filters yet.') }}</p>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('Try a wider price range, another category, or browse the flash deals.') }}</p>
                    <a href="{{ route('products.index', ['deals' => 1]) }}" class="btn btn-primary mt-6">{{ __('See flash deals') }}</a>
                </div>
            @else
                <div class="shop-product-grid shop-product-grid--four">
                    @foreach ($products as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $products->links('pagination::tailwind') }}
                </div>
            @endif
        </section>
    </div>
</main>
@endsection
