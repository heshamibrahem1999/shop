<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        {{ __('← :name dashboard', ['name' => $vendor->name]) }}
    </a>

    <div class="mt-6 flex flex-col justify-between gap-5 sm:flex-row sm:items-start">
        <div>
            <p class="eyebrow">{{ __('Catalog') }}</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Products') }}</h1>
            <p class="mt-2 text-sm text-slate-500">Manage the products sold by {{ $vendor->name }}.</p>
        </div>

        <a href="{{ route('vendor.products.create', ['vendor' => $vendor->public_id]) }}" class="inline-flex w-fit items-center justify-center rounded-full bg-brand-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-800">
            {{ __('Add product') }}
        </a>
    </div>

    @if ($vendor->status->value !== 'active')
        <div role="status" class="mt-7 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-900">
            {{ __('Your store is not active yet, so products can be saved as drafts but cannot be published.') }}
        </div>
    @endif

    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="{{ __('Search products…') }}"
            class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:max-w-sm"
        >
        <select wire:model.live="status" class="rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
            <option value="">{{ __('All statuses') }}</option>
            <option value="draft">{{ __('Draft') }}</option>
            <option value="active">{{ __('Active') }}</option>
            <option value="archived">{{ __('Archived') }}</option>
        </select>
    </div>

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($products as $product)
                <li wire:key="product-{{ $product->id }}" class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                    @if ($product->imageUrl())
                        <img loading="lazy" decoding="async" src="{{ $product->imageUrl() }}" alt="" class="h-16 w-16 shrink-0 rounded-2xl object-cover">
                    @else
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-xs font-semibold text-slate-400">{{ __('No image') }}</span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-slate-950">{{ $product->name }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $product->category->name }}
                            @if ($product->sku)
                                · SKU {{ $product->sku }}
                            @endif
                            · {{ $product->stock_quantity }} {{ __('in stock') }}
                        </p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $product->formattedEffectivePrice() }}
                            @if ($product->formattedWasPrice())
                                <del class="ms-1 font-normal text-slate-400">{{ $product->formattedWasPrice() }}</del>
                            @endif
                        </p>
                    </div>

                    <span @class([
                        'inline-flex w-fit rounded-full px-3 py-1.5 text-sm font-semibold',
                        'bg-emerald-50 text-emerald-700' => $product->status->value === 'active',
                        'bg-amber-50 text-amber-700' => $product->status->value === 'draft',
                        'bg-slate-100 text-slate-600' => $product->status->value === 'archived',
                    ])>
                        {{ str($product->status->value)->headline() }}
                    </span>

                    <div class="flex gap-2">
                        <a href="{{ route('vendor.products.edit', ['vendor' => $vendor->public_id, 'product' => $product->public_id]) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            {{ __('Edit') }}
                        </a>
                        <a href="{{ route('vendor.products.variants', ['vendor' => $vendor->public_id, 'product' => $product->public_id]) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            {{ __('Options') }}
                        </a>
                        <button
                            type="button"
                            wire:click="delete({{ $product->id }})"
                            wire:confirm="{{ __('Delete :name? This cannot be undone.', ['name' => $product->name]) }}"
                            class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50"
                        >
                            {{ __('Delete') }}
                        </button>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">
                    {{ __('No products found. Add your first product to get started.') }}
                </li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">
        {{ $products->links() }}
    </div>
</div>
