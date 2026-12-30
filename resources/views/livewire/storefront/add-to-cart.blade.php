<div>
    @if ($compact)
        @if ($hasVariants)
            <a href="{{ route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug]) }}"
                class="shop-icon-button shop-product-card__cart" aria-label="{{ __('Choose options for :name', ['name' => $product->name]) }}"
                title="{{ __('Choose options') }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.3" fill="currentColor"/><circle cx="18" cy="20" r="1.3" fill="currentColor"/></svg>
            </a>
        @else
            <button type="button" wire:click="add" wire:loading.attr="disabled"
                @disabled(! $product->isInStock())
                class="shop-icon-button shop-product-card__cart" aria-label="{{ __('Add :name to cart', ['name' => $product->name]) }}"
                title="{{ $product->isInStock() ? __('Add to cart') : __('Out of stock') }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.3" fill="currentColor"/><circle cx="18" cy="20" r="1.3" fill="currentColor"/></svg>
            </button>
        @endif
    @else
        @if ($hasVariants)
            <div class="mt-6 space-y-4">
                @foreach ($optionGroups as $group)
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-800">{{ $group->name }}</legend>
                        <div class="mt-2 flex flex-wrap gap-2" role="radiogroup" aria-label="{{ $group->name }}">
                            @foreach ($group->values as $value)
                                <label @class([
                                    'cursor-pointer rounded-full border px-4 py-2 text-sm font-semibold transition',
                                    'border-brand-700 bg-brand-700 text-white' => (int) ($selectedOptions[$group->getKey()] ?? 0) === $value->getKey(),
                                    'border-slate-300 bg-white text-slate-700 hover:border-brand-600' => (int) ($selectedOptions[$group->getKey()] ?? 0) !== $value->getKey(),
                                ])>
                                    <input type="radio" class="sr-only" wire:model.live="selectedOptions.{{ $group->getKey() }}" value="{{ $value->getKey() }}">
                                    {{ $value->value }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach

                @if ($selectedVariant)
                    <p class="flex flex-wrap items-center gap-3 text-sm">
                        @if ($selectedVariant->imageUrl())
                            <img src="{{ $selectedVariant->imageUrl() }}" alt="{{ $selectedVariant->label() }}" class="h-12 w-12 rounded-xl object-cover">
                        @endif
                        <span class="text-2xl font-extrabold tracking-tight text-brand-800">{{ $selectedVariant->formattedEffectivePrice() }}</span>
                        <span class="font-medium {{ $selectedVariant->stock_quantity > 0 ? 'text-emerald-700' : 'text-red-700' }}">
                            {{ $selectedVariant->stock_quantity > 0 ? __(':count in stock', ['count' => $selectedVariant->stock_quantity]) : __('Out of stock') }}
                        </span>
                        @if ($selectedVariant->sku)
                            <span class="text-slate-500">SKU {{ $selectedVariant->sku }}</span>
                        @endif
                    </p>
                @else
                    <p class="text-sm font-medium text-red-700">{{ __('This combination is not available.') }}</p>
                @endif
            </div>
        @endif

        <div class="mt-8 flex flex-wrap items-center gap-3">
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                {{ __('Quantity') }}
                <input type="number" wire:model="quantity" min="1" max="{{ max(1, $selectedVariant?->stock_quantity ?? $product->stock_quantity) }}"
                    class="w-20 rounded-2xl border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
            </label>
            <button type="button" wire:click="add" wire:loading.attr="disabled"
                @disabled($hasVariants ? ! $selectedVariant || $selectedVariant->stock_quantity < 1 : ! $product->isInStock())
                class="inline-flex items-center justify-center rounded-full bg-brand-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-not-allowed disabled:opacity-50">
                <span wire:loading.remove wire:target="add">{{ ($hasVariants ? $selectedVariant && $selectedVariant->stock_quantity > 0 : $product->isInStock()) ? __('Add to cart') : __('Out of stock') }}</span>
                <span wire:loading wire:target="add">{{ __('Adding…') }}</span>
            </button>
        </div>
    @endif
    @error('cart') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
