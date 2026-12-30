<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.products.index', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        {{ __('← Back to products') }}
    </a>

    <div class="mt-6">
        <p class="eyebrow">{{ $vendor->name }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">
            {{ $product ? 'Edit product' : 'Add product' }}
        </h1>
    </div>

    <form wire:submit="save" class="mt-8 space-y-6 card p-6 sm:p-8">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="label">{{ __('Product name') }}</label>
                <input id="name" type="text" wire:model.live.debounce.300ms="name" maxlength="190" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                    placeholder="Wireless Headphones">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="slug" class="label">{{ __('URL identifier') }}</label>
                <input id="slug" type="text" wire:model="slug" maxlength="200" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                    placeholder="wireless-headphones">
                <p class="mt-1.5 text-xs text-slate-500">{{ __('Use lowercase letters, numbers and hyphens.') }}</p>
                @error('slug') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="category_id" class="label">{{ __('Category') }}</label>
                <select id="category_id" wire:model="category_id" required
                    class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    <option value="">{{ __('Select a category') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sku" class="label">{{ __('SKU') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                <input id="sku" type="text" wire:model="sku" maxlength="64"
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                    placeholder="WH-1000">
                @error('sku') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="label">{{ __('Description') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                <textarea id="description" wire:model="description" rows="4" maxlength="5000"
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                    placeholder="{{ __('Tell customers about this product…') }}"></textarea>
                @error('description') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="price" class="label">{{ __('Price') }}</label>
                <input id="price" type="number" step="0.01" min="0" wire:model="price" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                    placeholder="199.00">
                @error('price') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="compare_at_price" class="label">{{ __('Compare-at price') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                <input id="compare_at_price" type="number" step="0.01" min="0" wire:model="compare_at_price"
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                    placeholder="249.00">
                <p class="mt-1.5 text-xs text-slate-500">{{ __('Shown crossed out when the product is on sale.') }}</p>
                @error('compare_at_price') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="currency" class="label">{{ __('Currency') }}</label>
                <select id="currency" wire:model="currency"
                    class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    <option value="EGP">{{ __('EGP — Egyptian Pound') }}</option>
                    <option value="USD">{{ __('USD — US Dollar') }}</option>
                    <option value="SAR">{{ __('SAR — Saudi Riyal') }}</option>
                    <option value="AED">{{ __('AED — UAE Dirham') }}</option>
                </select>
                @error('currency') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="stock_quantity" class="label">{{ __('Stock quantity') }}</label>
                <input id="stock_quantity" type="number" min="0" wire:model="stock_quantity" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                @error('stock_quantity') <p class="field-error">{{ $message }}</p> @enderror
                @if ($product && $product->variants()->exists())
                    <p class="mt-1.5 text-xs text-slate-500">
                        {{ __('This product has variants, so stock is managed per variant and this total follows them.') }}
                        <a href="{{ route('vendor.products.variants', ['vendor' => $vendor->public_id, 'product' => $product->public_id]) }}" class="font-semibold text-brand-800 underline underline-offset-2">{{ __('Manage options') }}</a>
                    </p>
                @endif
            </div>

            <div>
                <label for="low_stock_threshold" class="label">{{ __('Low-stock alert at') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                <input id="low_stock_threshold" type="number" min="0" wire:model="low_stock_threshold" placeholder="{{ __('Store default') }}"
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                <p class="mt-1.5 text-xs text-slate-500">{{ __('Alert the team when stock falls to this level. Empty uses the store default.') }}</p>
                @error('low_stock_threshold') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="status" class="label">{{ __('Status') }}</label>
                <select id="status" wire:model="status"
                    class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    @foreach ($statuses as $productStatus)
                        <option value="{{ $productStatus->value }}">{{ str($productStatus->value)->headline() }}</option>
                    @endforeach
                </select>
                @if ($vendor->status->value !== 'active')
                    <p class="mt-1.5 text-xs text-slate-500">{{ __('Products can be published once your store is active.') }}</p>
                @endif
                @error('status') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-semibold text-amber-950">{{ __('Flash deal') }} <span class="font-normal text-amber-700">{{ __('(optional)') }}</span></p>
                <p class="mt-1 text-xs leading-5 text-amber-800">{{ __('Set a lower price for a limited window. Shoppers pay the deal price only while the window is open; afterwards the regular price returns automatically.') }}</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="deal_price" class="label">{{ __('Deal price') }}</label>
                        <input id="deal_price" type="number" step="0.01" min="0" wire:model="deal_price"
                            class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                            placeholder="149.00">
                        @error('deal_price') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="deal_starts_at" class="label">{{ __('Starts at') }}</label>
                        <input id="deal_starts_at" type="datetime-local" wire:model="deal_starts_at"
                            class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                        @error('deal_starts_at') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="deal_ends_at" class="label">{{ __('Ends at') }}</label>
                        <input id="deal_ends_at" type="datetime-local" wire:model="deal_ends_at"
                            class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                        @error('deal_ends_at') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if ($product?->isFlashDealActive())
                    <p class="mt-3 text-xs font-semibold text-amber-800">{{ __('This deal is live now and ends') }} {{ $product->deal_ends_at->translatedFormat('M j, Y, g:i a') }}.</p>
                @endif
            </div>

            <div>
                <label for="image" class="label">{{ __('Product image') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                <input id="image" type="file" wire:model="image" accept="image/*"
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition file:me-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-700 focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                @if ($image)
                    <img loading="lazy" decoding="async" src="{{ $image->temporaryUrl() }}" alt="" class="mt-3 h-24 w-24 rounded-2xl object-cover">
                @elseif ($product?->imageUrl())
                    <img loading="lazy" decoding="async" src="{{ $product->imageUrl() }}" alt="" class="mt-3 h-24 w-24 rounded-2xl object-cover">
                @endif
                @error('image') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('vendor.products.index', ['vendor' => $vendor->public_id]) }}" class="inline-flex items-center justify-center rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                {{ __('Cancel') }}
            </a>
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-full bg-brand-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="save">{{ $product ? 'Save changes' : 'Create product' }}</span>
                <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
            </button>
        </div>
    </form>
</div>
