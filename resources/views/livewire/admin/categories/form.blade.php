<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('admin.categories.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">{{ __('← Categories') }}</a>

    <div class="mt-6">
        <p class="eyebrow">{{ __('Administration') }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ $category ? 'Edit category' : 'Add category' }}</h1>
    </div>

    <form wire:submit="save" class="mt-8 space-y-6 card p-6 sm:p-8">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="label">{{ __('Name') }}</label>
                <input id="name" type="text" wire:model.live.debounce.300ms="name" maxlength="120" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                    placeholder="Electronics">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="slug" class="label">{{ __('URL identifier') }}</label>
                <input id="slug" type="text" wire:model="slug" maxlength="140" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                    placeholder="electronics">
                <p class="mt-1.5 text-xs text-slate-500">{{ __('Use lowercase letters, numbers and hyphens.') }}</p>
                @error('slug') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="parent_id" class="label">{{ __('Parent category') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                <select id="parent_id" wire:model="parent_id"
                    class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    <option value="">{{ __('Top level') }}</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                    @endforeach
                </select>
                @error('parent_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sort_order" class="label">{{ __('Sort order') }}</label>
                <input id="sort_order" type="number" min="0" wire:model="sort_order" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                <p class="mt-1.5 text-xs text-slate-500">{{ __('Lower numbers appear first.') }}</p>
                @error('sort_order') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="image" class="label">{{ __('Image') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                <input id="image" type="file" wire:model="image" accept="image/*"
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition file:me-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-700 focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                @if ($image)
                    <img loading="lazy" decoding="async" src="{{ $image->temporaryUrl() }}" alt="" class="mt-3 h-24 w-24 rounded-2xl object-cover">
                @elseif ($category?->imageUrl())
                    <img loading="lazy" decoding="async" src="{{ $category->imageUrl() }}" alt="" class="mt-3 h-24 w-24 rounded-2xl object-cover">
                    <label class="mt-3 flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model="remove_image" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                        {{ __('Remove current image') }}
                    </label>
                @endif
                @error('image') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-end pb-1">
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                    {{ __('Active on the storefront') }}
                </label>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center justify-center rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('Cancel') }}</a>
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-full bg-brand-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="save">{{ $category ? 'Save changes' : 'Create category' }}</span>
                <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
            </button>
        </div>
    </form>
</div>
