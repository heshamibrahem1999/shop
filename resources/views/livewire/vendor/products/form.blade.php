<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.products.index', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        ← Back to products
    </a>

    <div class="mt-6">
        <p class="text-sm font-semibold text-orange-600">{{ $vendor->name }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">
            {{ $product ? 'Edit product' : 'Add product' }}
        </h1>
    </div>

    <form wire:submit="save" class="mt-8 space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Product name</label>
                <input id="name" type="text" wire:model.live.debounce.300ms="name" maxlength="190" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="Wireless Headphones">
                @error('name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-700">URL identifier</label>
                <input id="slug" type="text" wire:model="slug" maxlength="200" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="wireless-headphones">
                <p class="mt-1.5 text-xs text-slate-500">Use lowercase letters, numbers and hyphens.</p>
                @error('slug') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="category_id" class="mb-1.5 block text-sm font-medium text-slate-700">Category</label>
                <select id="category_id" wire:model="category_id" required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                    <option value="">Select a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sku" class="mb-1.5 block text-sm font-medium text-slate-700">SKU <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="sku" type="text" wire:model="sku" maxlength="64"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="WH-1000">
                @error('sku') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea id="description" wire:model="description" rows="4" maxlength="5000"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="Tell customers about this product…"></textarea>
                @error('description') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="price" class="mb-1.5 block text-sm font-medium text-slate-700">Price</label>
                <input id="price" type="number" step="0.01" min="0" wire:model="price" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="199.00">
                @error('price') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="compare_at_price" class="mb-1.5 block text-sm font-medium text-slate-700">Compare-at price <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="compare_at_price" type="number" step="0.01" min="0" wire:model="compare_at_price"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="249.00">
                <p class="mt-1.5 text-xs text-slate-500">Shown crossed out when the product is on sale.</p>
                @error('compare_at_price') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="currency" class="mb-1.5 block text-sm font-medium text-slate-700">Currency</label>
                <select id="currency" wire:model="currency"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                    <option value="EGP">EGP — Egyptian Pound</option>
                    <option value="USD">USD — US Dollar</option>
                    <option value="SAR">SAR — Saudi Riyal</option>
                    <option value="AED">AED — UAE Dirham</option>
                </select>
                @error('currency') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="stock_quantity" class="mb-1.5 block text-sm font-medium text-slate-700">Stock quantity</label>
                <input id="stock_quantity" type="number" min="0" wire:model="stock_quantity" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('stock_quantity') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">Status</label>
                <select id="status" wire:model="status"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                    @foreach ($statuses as $productStatus)
                        <option value="{{ $productStatus->value }}">{{ str($productStatus->value)->headline() }}</option>
                    @endforeach
                </select>
                @if ($vendor->status->value !== 'active')
                    <p class="mt-1.5 text-xs text-slate-500">Products can be published once your store is active.</p>
                @endif
                @error('status') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-semibold text-amber-950">Flash deal <span class="font-normal text-amber-700">(optional)</span></p>
                <p class="mt-1 text-xs leading-5 text-amber-800">Set a lower price for a limited window. Shoppers pay the deal price only while the window is open; afterwards the regular price returns automatically.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="deal_price" class="mb-1.5 block text-sm font-medium text-slate-700">Deal price</label>
                        <input id="deal_price" type="number" step="0.01" min="0" wire:model="deal_price"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                            placeholder="149.00">
                        @error('deal_price') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="deal_starts_at" class="mb-1.5 block text-sm font-medium text-slate-700">Starts at</label>
                        <input id="deal_starts_at" type="datetime-local" wire:model="deal_starts_at"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                        @error('deal_starts_at') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="deal_ends_at" class="mb-1.5 block text-sm font-medium text-slate-700">Ends at</label>
                        <input id="deal_ends_at" type="datetime-local" wire:model="deal_ends_at"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                        @error('deal_ends_at') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if ($product?->isFlashDealActive())
                    <p class="mt-3 text-xs font-semibold text-amber-800">This deal is live now and ends {{ $product->deal_ends_at->format('M j, Y, g:i a') }}.</p>
                @endif
            </div>

            <div>
                <label for="image" class="mb-1.5 block text-sm font-medium text-slate-700">Product image <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="image" type="file" wire:model="image" accept="image/*"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-700 focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @if ($image)
                    <img src="{{ $image->temporaryUrl() }}" alt="" class="mt-3 h-24 w-24 rounded-xl object-cover">
                @elseif ($product?->imageUrl())
                    <img src="{{ $product->imageUrl() }}" alt="" class="mt-3 h-24 w-24 rounded-xl object-cover">
                @endif
                @error('image') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('vendor.products.index', ['vendor' => $vendor->public_id]) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="save">{{ $product ? 'Save changes' : 'Create product' }}</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</div>
