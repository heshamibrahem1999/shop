<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">{{ __('← :name dashboard', ['name' => $vendor->name]) }}</a>

    <p class="eyebrow mt-6">{{ __('Seller workspace') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Shipping & stock alerts') }}</h1>
    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
        {{ __('Zones price delivery by the buyer\'s governorate and city. The most specific matching zone wins; a zone with both left empty is your catch-all rate. With no matching zone, delivery stays free.') }}
    </p>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
        <section class="overflow-hidden card" aria-label="{{ __('Shipping zones') }}">
            <ul class="divide-y divide-slate-100">
                @forelse ($zones as $zone)
                    <li wire:key="zone-{{ $zone->public_id }}" class="flex flex-wrap items-start justify-between gap-3 p-5">
                        <div>
                            <p class="font-semibold text-slate-950">
                                {{ $zone->name }}
                                @unless ($zone->is_active)
                                    <span class="badge ms-2 bg-slate-100 text-slate-600">{{ __('Inactive') }}</span>
                                @endunless
                            </p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $zone->areaLabel() }} · {{ $zone->fee_minor === 0 ? 'Free' : $zone->formattedFee() }}
                                @if ($zone->free_over_minor !== null)
                                    · free over {{ $zone->formattedFreeOver() }}
                                @endif
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="edit('{{ $zone->public_id }}')" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Edit') }}</button>
                            <button type="button" wire:click="delete('{{ $zone->public_id }}')" wire:confirm="{{ __('Delete the :name shipping zone?', ['name' => $zone->name]) }}" class="btn btn-secondary min-h-10 px-4 py-2 text-red-700">{{ __('Delete') }}</button>
                        </div>
                    </li>
                @empty
                    <li class="p-8 text-center text-sm leading-6 text-slate-500">
                        {{ __('No shipping zones yet — every order ships free. Add your first zone to start charging for delivery.') }}
                    </li>
                @endforelse
            </ul>
        </section>

        <div class="space-y-6">
            <section class="card p-6" aria-labelledby="zone-form-title">
                <h2 id="zone-form-title" class="text-lg font-semibold text-slate-950">{{ $editingZoneId ? 'Edit shipping zone' : 'Add a shipping zone' }}</h2>
                <form wire:submit="save" class="mt-5 space-y-4">
                    <div>
                        <label for="zone-name" class="label">{{ __('Zone name') }}</label>
                        <input id="zone-name" type="text" wire:model="name" required placeholder="Alexandria delivery" class="input">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="zone-state" class="label">{{ __('Governorate') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                            <input id="zone-state" type="text" wire:model="state" placeholder="Alexandria" class="input">
                            @error('state') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="zone-city" class="label">{{ __('City') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                            <input id="zone-city" type="text" wire:model="city" placeholder="Smouha" class="input">
                            @error('city') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="zone-fee" class="label">{{ __('Flat fee') }}</label>
                            <input id="zone-fee" type="number" step="0.01" min="0" wire:model="fee" required placeholder="50.00" class="input">
                            @error('fee') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="zone-free-over" class="label">{{ __('Free over') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                            <input id="zone-free-over" type="number" step="0.01" min="0" wire:model="free_over" placeholder="500.00" class="input">
                            @error('free_over') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="zone-currency" class="label">{{ __('Currency') }}</label>
                            <select id="zone-currency" wire:model="currency" class="input">
                                @foreach (['EGP', 'USD', 'SAR'] as $code)
                                    <option value="{{ $code }}">{{ $code }}</option>
                                @endforeach
                            </select>
                            @error('currency') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                        {{ __('Zone is active') }}
                    </label>
                    <div class="flex gap-2">
                        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary">{{ $editingZoneId ? 'Save zone' : 'Add zone' }}</button>
                        @if ($editingZoneId)
                            <button type="button" wire:click="cancelEdit" class="btn btn-secondary">{{ __('Cancel') }}</button>
                        @endif
                    </div>
                </form>
            </section>

            <section class="card p-6" aria-labelledby="low-stock-title">
                <h2 id="low-stock-title" class="text-lg font-semibold text-slate-950">{{ __('Low-stock alerts') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    {{ __('Alert the inventory team when a product\'s stock falls to this level or below. A product can override it in its own form; leave empty to use the default of 5.') }}
                </p>
                <form wire:submit="saveLowStockThreshold" class="mt-4 flex flex-wrap items-end gap-3">
                    <div>
                        <label for="low-stock-threshold" class="label">{{ __('Default alert level') }}</label>
                        <input id="low-stock-threshold" type="number" min="0" wire:model="low_stock_threshold" placeholder="5" class="input w-32">
                        @error('low_stock_threshold') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </form>
            </section>
        </div>
    </div>
</div>
