<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Products') }}</h1>
    @include('livewire.admin.partials.nav')

    @error('product')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <div class="mt-8 flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="$set('status', '')" @class([
                'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                'bg-slate-950 text-white' => $status === '',
                'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $status !== '',
            ])>{{ __('All') }}</button>
            @foreach ($statuses as $productStatus)
                <button type="button" wire:click="$set('status', '{{ $productStatus->value }}')" @class([
                    'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                    'bg-slate-950 text-white' => $status === $productStatus->value,
                    'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $status !== $productStatus->value,
                ])>{{ $productStatus->label() }} ({{ $counts[$productStatus->value] ?? 0 }})</button>
            @endforeach
        </div>
        <div class="flex flex-col gap-3 sm:flex-row lg:ms-auto">
            <select wire:model.live="vendor" class="rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                <option value="">{{ __('All vendors') }}</option>
                @foreach ($vendors as $vendorOption)
                    <option value="{{ $vendorOption->public_id }}">{{ $vendorOption->name }}</option>
                @endforeach
            </select>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search name or SKU') }}"
                class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:max-w-xs">
        </div>
    </div>

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($products as $product)
                <li wire:key="admin-product-{{ $product->getKey() }}" class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                    @if ($product->imageUrl())
                        <img loading="lazy" decoding="async" src="{{ $product->imageUrl() }}" alt="" class="h-16 w-16 shrink-0 rounded-2xl object-cover">
                    @else
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-xs font-semibold text-slate-400">{{ __('No image') }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-950">{{ $product->name }}</span>
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-700' => $product->status->value === 'active',
                                'bg-slate-100 text-slate-600' => $product->status->value === 'draft',
                                'bg-red-50 text-red-700' => $product->status->value === 'archived',
                            ])>{{ $product->status->label() }}</span>
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $product->vendor->name }} · {{ $product->category->name }}@if ($product->sku) · SKU {{ $product->sku }}@endif
                        </p>
                        <p class="mt-1 text-xs text-slate-400">{{ $product->formattedEffectivePrice() }} · {{ $product->stock_quantity }} {{ __('in stock') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($product->status->value === 'active')
                            <a href="{{ route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug]) }}"
                                class="rounded-2xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('View') }}</a>
                        @endif
                        @if ($product->status->value !== 'archived')
                            <button type="button" wire:click="archive('{{ $product->public_id }}')" wire:confirm="{{ __('Archive :name? It will be removed from sale.', ['name' => $product->name]) }}"
                                class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Archive') }}</button>
                        @else
                            <button type="button" wire:click="restore('{{ $product->public_id }}')" wire:confirm="{{ __('Restore :name?', ['name' => $product->name]) }}"
                                class="rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Restore') }}</button>
                        @endif
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">{{ __('No products match this filter.') }}</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $products->links() }}</div>
</div>
