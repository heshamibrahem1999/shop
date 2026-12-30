<div>
    @if ($compact)
        <button type="button" wire:click="add" wire:loading.attr="disabled"
            @disabled(! $product->isInStock())
            class="shop-icon-button shop-product-card__cart" aria-label="{{ __('Add :name to cart', ['name' => $product->name]) }}"
            title="{{ $product->isInStock() ? __('Add to cart') : __('Out of stock') }}">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.3" fill="currentColor"/><circle cx="18" cy="20" r="1.3" fill="currentColor"/></svg>
        </button>
    @else
        <div class="mt-8 flex flex-wrap items-center gap-3">
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                {{ __('Quantity') }}
                <input type="number" wire:model="quantity" min="1" max="{{ max(1, $product->stock_quantity) }}"
                    class="w-20 rounded-2xl border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
            </label>
            <button type="button" wire:click="add" wire:loading.attr="disabled"
                @disabled(! $product->isInStock())
                class="inline-flex items-center justify-center rounded-full bg-brand-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-not-allowed disabled:opacity-50">
                <span wire:loading.remove wire:target="add">{{ $product->isInStock() ? __('Add to cart') : __('Out of stock') }}</span>
                <span wire:loading wire:target="add">{{ __('Adding…') }}</span>
            </button>
        </div>
    @endif
    @error('cart') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
