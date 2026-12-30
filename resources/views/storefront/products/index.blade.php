@extends('layouts.storefront')

@section('title', __('Products — Shop'))

@section('content')
<main id="main-content" class="shop-main">
    <div class="shop-container mt-6">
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

            <form method="GET" action="{{ route('products.index') }}" class="card mb-6 p-4" aria-label="{{ __('Filter and sort products') }}"
                x-data="{ filtersOpen: {{ ($vendorSlug !== '' || $minPrice !== '' || $maxPrice !== '' || $minRating !== '' || $inStockOnly || $dealsOnly) ? 'true' : 'false' }} }">
                @if ($categorySlug !== '')
                    <input type="hidden" name="category" value="{{ $categorySlug }}">
                @endif
                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative min-w-52 flex-1" x-data="shopSearchSuggestions('{{ route('search.suggestions') }}')" x-on:click.outside="close()" x-on:keydown.escape="close()">
                        <label for="listing-search" class="sr-only">{{ __('Search') }}</label>
                        <input id="listing-search" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search products, stores…') }}"
                            x-model="query" x-on:input="onInput()" x-on:focus="if (hasResults) open = true" autocomplete="off" aria-autocomplete="list" :aria-expanded="open"
                            class="input py-2.5">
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
                    <div class="flex items-center gap-2">
                        <label for="listing-sort" class="sr-only">{{ __('Sort by') }}</label>
                        <select id="listing-sort" name="sort" class="input w-auto py-2.5" onchange="this.form.submit()">
                            <option value="newest" @selected($sort === 'newest')>{{ __('Newest first') }}</option>
                            <option value="price_asc" @selected($sort === 'price_asc')>{{ __('Price: low to high') }}</option>
                            <option value="price_desc" @selected($sort === 'price_desc')>{{ __('Price: high to low') }}</option>
                            <option value="rating" @selected($sort === 'rating')>{{ __('Highest rated') }}</option>
                            <option value="name" @selected($sort === 'name')>{{ __('Name A–Z') }}</option>
                        </select>
                        <button type="button" class="btn btn-secondary min-h-11 px-4 py-2.5" x-on:click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen">
                            {{ __('Filters') }}
                        </button>
                        <button type="submit" class="btn btn-primary min-h-11 px-5 py-2.5">{{ __('Search') }}</button>
                    </div>
                </div>
                <div x-show="filtersOpen" x-cloak class="mt-4 grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="listing-vendor" class="label">{{ __('Store') }}</label>
                        <select id="listing-vendor" name="vendor" class="input" onchange="this.form.submit()">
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
                        <select id="listing-min-rating" name="min_rating" class="input" onchange="this.form.submit()">
                            <option value="">{{ __('Any rating') }}</option>
                            @foreach ([4, 3, 2, 1] as $rating)
                                <option value="{{ $rating }}" @selected((string) $minRating === (string) $rating)>{{ $rating }} ★ &amp; up</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3 sm:col-span-2 lg:col-span-4">
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="in_stock" value="1" @checked($inStockOnly) onchange="this.form.submit()" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                            {{ __('In stock only') }}
                        </label>
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="on_sale" value="1" @checked($dealsOnly) onchange="this.form.submit()" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                            {{ __('On sale only') }}
                        </label>
                        <div class="ms-auto flex gap-2">
                            @if ($activeFilters !== [])
                                <a href="{{ route('products.index') }}" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Clear filters') }}</a>
                            @endif
                            <button type="submit" class="btn btn-primary min-h-10 px-5 py-2">{{ __('Apply') }}</button>
                        </div>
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
