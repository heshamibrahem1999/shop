<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow">{{ __('Side by side') }}</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Compare products') }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ $products->count() }} of {{ $maxProducts }} products in your compare tray.</p>
        </div>
        @if ($products->isNotEmpty())
            <button type="button" wire:click="clear" class="btn btn-secondary">{{ __('Clear all') }}</button>
        @endif
    </div>

    @if ($products->isEmpty())
        <section class="empty-state mt-10">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('Nothing to compare yet') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">Add up to {{ $maxProducts }} products with the compare button on any product card.</p>
            <a href="{{ route('products.index') }}" class="btn btn-primary mt-6">{{ __('Browse products') }}</a>
        </section>
    @else
        <div class="table-wrap mt-8">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col"><span class="sr-only">{{ __('Detail') }}</span></th>
                        @foreach ($products as $product)
                            <th scope="col" wire:key="compare-head-{{ $product->public_id }}">
                                @if ($product->imageUrl())
                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="mb-3 h-28 w-28 rounded-2xl bg-slate-50 object-contain p-2">
                                @endif
                                <a href="{{ route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug]) }}" class="text-base font-bold normal-case tracking-normal text-slate-950 transition hover:text-brand-700">{{ $product->name }}</a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row" class="px-4 py-3.5 text-start font-semibold text-slate-900">{{ __('Price') }}</th>
                        @foreach ($products as $product)
                            <td wire:key="compare-price-{{ $product->public_id }}">
                                <span class="font-bold text-brand-800">{{ $product->formattedEffectivePrice() }}</span>
                                @if ($product->formattedWasPrice()) <del class="ms-1 text-slate-400">{{ $product->formattedWasPrice() }}</del> @endif
                                @if ($product->discountPercentage()) <span class="badge badge-deal ms-1">-{{ $product->discountPercentage() }}%</span> @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3.5 text-start font-semibold text-slate-900">{{ __('Rating') }}</th>
                        @foreach ($products as $product)
                            <td wire:key="compare-rating-{{ $product->public_id }}">
                                @if ($product->reviewsCount() > 0)
                                    ★ {{ number_format($product->averageRating(), 1) }} ({{ $product->reviewsCount() }} {{ __(Str::plural('review', $product->reviewsCount())) }})
                                @else
                                    No reviews yet
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3.5 text-start font-semibold text-slate-900">{{ __('Store') }}</th>
                        @foreach ($products as $product)
                            <td wire:key="compare-vendor-{{ $product->public_id }}">
                                <a href="{{ route('store.show', ['slug' => $product->vendor->slug]) }}" class="font-medium transition hover:text-brand-700">{{ $product->vendor->name }}</a>
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3.5 text-start font-semibold text-slate-900">{{ __('Category') }}</th>
                        @foreach ($products as $product)
                            <td wire:key="compare-category-{{ $product->public_id }}">{{ $product->category->name }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3.5 text-start font-semibold text-slate-900">{{ __('Availability') }}</th>
                        @foreach ($products as $product)
                            <td wire:key="compare-stock-{{ $product->public_id }}" class="{{ $product->isInStock() ? 'font-semibold text-emerald-700' : 'font-semibold text-red-700' }}">
                                {{ $product->isInStock() ? 'In stock ('.$product->stock_quantity.')' : 'Out of stock' }}
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3.5 text-start font-semibold text-slate-900">{{ __('SKU') }}</th>
                        @foreach ($products as $product)
                            <td wire:key="compare-sku-{{ $product->public_id }}">{{ $product->sku ?: '—' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3.5 text-start font-semibold text-slate-900">{{ __('Description') }}</th>
                        @foreach ($products as $product)
                            <td wire:key="compare-description-{{ $product->public_id }}" class="max-w-xs align-top leading-6">{{ $product->description ?: '—' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3.5 text-start font-semibold text-slate-900"><span class="sr-only">{{ __('Actions') }}</span></th>
                        @foreach ($products as $product)
                            <td wire:key="compare-actions-{{ $product->public_id }}">
                                <div class="flex flex-wrap items-center gap-2">
                                    <livewire:storefront.add-to-cart :product="$product" :key="'compare-add-'.$product->public_id" />
                                    <button type="button" wire:click="remove({{ $product->getKey() }})" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Remove') }}</button>
                                </div>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
