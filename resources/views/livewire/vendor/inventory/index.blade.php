<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        {{ __('← :name dashboard', ['name' => $vendor->name]) }}
    </a>

    <p class="eyebrow mt-6">{{ __('Inventory') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Stock & movements') }}</h1>
    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
        {{ __('Adjust stock with a reason and see every movement: orders, cancellations, returns and manual changes.') }}
    </p>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
        <section class="card p-6" aria-labelledby="stock-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="stock-title" class="text-lg font-semibold text-slate-950">{{ __('Current stock') }}</h2>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search products…') }}"
                    class="input w-full max-w-xs" aria-label="{{ __('Search products') }}">
            </div>

            <ul class="mt-5 divide-y divide-slate-100">
                @forelse ($products as $product)
                    <li wire:key="stock-{{ $product->getKey() }}" class="py-3">
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-semibold text-slate-950">{{ $product->name }}</span>
                            <span @class([
                                'badge',
                                'bg-red-50 text-red-700' => $product->stock_quantity === 0,
                                'bg-amber-50 text-amber-800' => $product->stock_quantity > 0 && $product->isLowStock(),
                                'bg-emerald-50 text-emerald-700' => ! $product->isLowStock(),
                            ])>{{ __(':count in stock', ['count' => $product->stock_quantity]) }}</span>
                        </div>
                        @if ($product->variants->isNotEmpty())
                            <ul class="mt-2 space-y-1 ps-4 text-sm text-slate-600">
                                @foreach ($product->variants as $variant)
                                    <li wire:key="stock-variant-{{ $variant->getKey() }}" class="flex items-center justify-between gap-3">
                                        <span>{{ $variant->label() }}@unless ($variant->is_active) <span class="text-slate-400">({{ __('not on sale') }})</span>@endunless</span>
                                        <span class="font-medium">{{ $variant->stock_quantity }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">{{ __('No products found.') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="card h-fit p-6" aria-labelledby="adjust-title">
            <h2 id="adjust-title" class="text-lg font-semibold text-slate-950">{{ __('Adjust stock') }}</h2>
            <form wire:submit="adjust" class="mt-4 space-y-4">
                <div>
                    <label class="label" for="adjust-target">{{ __('Product or variant') }}</label>
                    <select id="adjust-target" wire:model="target" class="input">
                        <option value="">{{ __('Choose…') }}</option>
                        @foreach ($products as $product)
                            @if ($product->variants->isEmpty())
                                <option value="product:{{ $product->getKey() }}">{{ $product->name }} ({{ $product->stock_quantity }})</option>
                            @else
                                <optgroup label="{{ $product->name }}">
                                    @foreach ($product->variants as $variant)
                                        <option value="variant:{{ $variant->getKey() }}">{{ $variant->label() }} ({{ $variant->stock_quantity }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    @error('target') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="adjust-amount">{{ __('Units to add or remove') }}</label>
                    <input id="adjust-amount" type="number" wire:model="adjustment" placeholder="{{ __('e.g. 10 or -3') }}" class="input">
                    @error('adjustment') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="adjust-reason">{{ __('Reason') }}</label>
                    <input id="adjust-reason" type="text" wire:model="reason" placeholder="{{ __('e.g. New delivery, damaged units') }}" class="input">
                    @error('reason') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-primary w-full">{{ __('Save adjustment') }}</button>
            </form>
        </section>
    </div>

    <section class="card mt-6 p-6" aria-labelledby="movements-title">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="movements-title" class="text-lg font-semibold text-slate-950">{{ __('Movement history') }}</h2>
            <select wire:model.live="type" class="input w-full max-w-52" aria-label="{{ __('Movement type') }}">
                <option value="">{{ __('All movements') }}</option>
                <option value="order">{{ __('Orders') }}</option>
                <option value="cancel">{{ __('Cancellations') }}</option>
                <option value="return">{{ __('Returns') }}</option>
                <option value="manual">{{ __('Manual adjustments') }}</option>
            </select>
        </div>

        <div class="table-wrap mt-4">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('When') }}</th>
                        <th>{{ __('Product') }}</th>
                        <th>{{ __('Movement') }}</th>
                        <th>{{ __('Change') }}</th>
                        <th>{{ __('Stock after') }}</th>
                        <th>{{ __('Details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr wire:key="movement-{{ $movement->getKey() }}">
                            <td class="whitespace-nowrap">{{ $movement->created_at->translatedFormat('M j, Y, g:i a') }}</td>
                            <td>
                                <span class="font-medium text-slate-900">{{ $movement->product?->name ?? __('Removed product') }}</span>
                                @if ($movement->variant)
                                    <span class="block text-xs text-slate-500">{{ $movement->variant->label() }}</span>
                                @endif
                            </td>
                            <td>{{ __(ucfirst($movement->type)) }}</td>
                            <td class="font-semibold {{ $movement->quantity_delta >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                                {{ $movement->quantity_delta >= 0 ? '+' : '' }}{{ $movement->quantity_delta }}
                            </td>
                            <td>{{ $movement->stock_after }}</td>
                            <td class="text-slate-500">
                                @if ($movement->order) {{ __('Order') }} {{ $movement->order->reference() }} @endif
                                @if ($movement->reason) {{ $movement->reason }} @endif
                                @if ($movement->user) · {{ $movement->user->name }} @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-slate-500">{{ __('No stock movements yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $movements->links() }}</div>
    </section>
</div>
