<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.products.index', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        {{ __('← Products') }}
    </a>

    <p class="eyebrow mt-6">{{ __('Options & variants') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ $product->name }}</h1>
    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
        {{ __('Add options such as Size or Color, give each its values, then generate the combinations. Every variant has its own SKU, price and stock. Leave the variant price empty to use the product price plus or minus the difference.') }}
    </p>

    <section class="card mt-8 p-6" aria-labelledby="options-title">
        <h2 id="options-title" class="text-lg font-semibold text-slate-950">{{ __('Options') }}</h2>

        <form wire:submit="addGroup" class="mt-4 flex flex-wrap gap-3">
            <label class="sr-only" for="new-group">{{ __('Option name') }}</label>
            <input id="new-group" type="text" wire:model="new_group_name" placeholder="{{ __('e.g. Size') }}"
                class="input w-full max-w-xs">
            <button type="submit" class="btn btn-primary">{{ __('Add option') }}</button>
        </form>
        @error('new_group_name') <p class="field-error">{{ $message }}</p> @enderror

        <div class="mt-6 grid gap-4 md:grid-cols-2">
            @forelse ($groups as $group)
                <div wire:key="group-{{ $group->getKey() }}" class="rounded-2xl border border-slate-200 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-semibold text-slate-950">{{ $group->name }}</h3>
                        <button type="button" wire:click="deleteGroup({{ $group->getKey() }})"
                            wire:confirm="{{ __('Remove this option and every variant built on it?') }}"
                            class="text-sm font-semibold text-red-600 transition hover:text-red-700">{{ __('Remove') }}</button>
                    </div>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($group->values as $value)
                            <li wire:key="value-{{ $value->getKey() }}" class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-800">
                                {{ $value->value }}
                                <button type="button" wire:click="deleteValue({{ $value->getKey() }})"
                                    wire:confirm="{{ __('Remove this value and its variants?') }}"
                                    aria-label="{{ __('Remove :value', ['value' => $value->value]) }}"
                                    class="font-bold text-slate-500 transition hover:text-red-600">×</button>
                            </li>
                        @endforeach
                    </ul>
                    <form wire:submit="addValue({{ $group->getKey() }})" class="mt-4 flex gap-2">
                        <label class="sr-only" for="value-{{ $group->getKey() }}">{{ __('New :name value', ['name' => $group->name]) }}</label>
                        <input id="value-{{ $group->getKey() }}" type="text" wire:model="new_values.{{ $group->getKey() }}"
                            placeholder="{{ __('e.g. Large') }}" class="input w-full">
                        <button type="submit" class="btn btn-secondary shrink-0">{{ __('Add') }}</button>
                    </form>
                    @error('new_values.'.$group->getKey()) <p class="field-error">{{ $message }}</p> @enderror
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('No options yet. This product sells as a single item until you add some.') }}</p>
            @endforelse
        </div>

        @if ($groups->isNotEmpty())
            <button type="button" wire:click="generate" class="btn btn-accent mt-6">
                {{ __('Generate combinations') }}
            </button>
            @error('options') <p class="field-error">{{ $message }}</p> @enderror
        @endif
    </section>

    <section class="card mt-6 p-6" aria-labelledby="variants-title">
        <h2 id="variants-title" class="text-lg font-semibold text-slate-950">{{ __('Variants') }}</h2>

        @if ($variants->isEmpty())
            <p class="mt-3 text-sm text-slate-500">{{ __('No variants yet.') }}</p>
        @else
            <div class="table-wrap mt-4">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Combination') }}</th>
                            <th>SKU</th>
                            <th>{{ __('Price (:currency)', ['currency' => $product->currency]) }}</th>
                            <th>{{ __('Difference') }}</th>
                            <th>{{ __('Stock') }}</th>
                            <th>{{ __('On sale') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($variants as $variant)
                            <tr wire:key="variant-{{ $variant->getKey() }}">
                                <td>
                                    <span class="flex items-center gap-2 font-medium text-slate-900">
                                        @if ($variant->imageUrl())
                                            <img src="{{ $variant->imageUrl() }}" alt="" class="h-9 w-9 rounded-lg object-cover">
                                        @endif
                                        {{ $variant->label() }}
                                    </span>
                                    <span class="text-xs text-slate-500">{{ $variant->formattedEffectivePrice() }}</span>
                                </td>
                                <td><input type="text" wire:model="variant_edits.{{ $variant->getKey() }}.sku" class="input w-32" aria-label="SKU"></td>
                                <td><input type="number" step="0.01" min="0" wire:model="variant_edits.{{ $variant->getKey() }}.price" placeholder="{{ __('Product price') }}" class="input w-28" aria-label="{{ __('Price') }}"></td>
                                <td><input type="number" step="0.01" wire:model="variant_edits.{{ $variant->getKey() }}.delta" class="input w-24" aria-label="{{ __('Difference') }}"></td>
                                <td><input type="number" min="0" wire:model="variant_edits.{{ $variant->getKey() }}.stock" class="input w-24" aria-label="{{ __('Stock') }}"></td>
                                <td><input type="checkbox" wire:model="variant_edits.{{ $variant->getKey() }}.is_active" class="h-5 w-5 rounded border-slate-300 text-brand-700" aria-label="{{ __('On sale') }}"></td>
                                <td>
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="saveVariant({{ $variant->getKey() }})" class="btn btn-primary min-h-9 px-4 py-1.5">{{ __('Save') }}</button>
                                        <button type="button" wire:click="deleteVariant({{ $variant->getKey() }})"
                                            wire:confirm="{{ __('Remove this variant?') }}"
                                            class="text-sm font-semibold text-red-600 transition hover:text-red-700">{{ __('Remove') }}</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <form wire:submit="uploadVariantImage" class="mt-6 flex flex-wrap items-end gap-3">
                <label class="text-sm font-medium text-slate-700">
                    {{ __('Variant image') }}
                    <select wire:model="image_variant_id" class="input mt-1 block">
                        <option value="">{{ __('Choose a variant') }}</option>
                        @foreach ($variants as $variant)
                            <option value="{{ $variant->getKey() }}">{{ $variant->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <input type="file" wire:model="variant_image" accept="image/jpeg,image/png,image/webp,image/gif" class="text-sm">
                <button type="submit" class="btn btn-secondary">{{ __('Upload image') }}</button>
            </form>
            @error('image_variant_id') <p class="field-error">{{ $message }}</p> @enderror
            @error('variant_image') <p class="field-error">{{ $message }}</p> @enderror
        @endif
    </section>
</div>
