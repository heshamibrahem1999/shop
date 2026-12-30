<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Categories') }}</h1>
        <a href="{{ route('admin.categories.create') }}" class="rounded-full bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800">{{ __('Add category') }}</a>
    </div>
    @include('livewire.admin.partials.nav')

    @error('category')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search categories') }}"
        class="mt-8 w-full rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:max-w-xs">

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($categories as $category)
                <li wire:key="admin-category-{{ $category->getKey() }}" class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                    @if ($category->imageUrl())
                        <img loading="lazy" decoding="async" src="{{ $category->imageUrl() }}" alt="" class="h-14 w-14 shrink-0 rounded-2xl object-cover">
                    @else
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-xs font-semibold text-slate-400">{{ __('No image') }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-950">{{ $category->name }}</span>
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-700' => $category->is_active,
                                'bg-slate-100 text-slate-600' => ! $category->is_active,
                            ])>{{ $category->is_active ? __('Active') : __('Inactive') }}</span>
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            /{{ $category->slug }}@if ($category->parent) · under {{ $category->parent->name }}@endif · sort {{ $category->sort_order }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ $category->products_count }} {{ __(Str::plural('product', $category->products_count)) }} ·
                            {{ $category->children_count }} {{ __(Str::plural('sub-category', $category->children_count)) }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.categories.edit', ['category' => $category->public_id]) }}"
                            class="rounded-2xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('Edit') }}</a>
                        <button type="button" wire:click="delete('{{ $category->public_id }}')" wire:confirm="{{ __('Delete :name? This cannot be undone.', ['name' => $category->name]) }}"
                            class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Delete') }}</button>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">{{ __('No categories match this search.') }}</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $categories->links() }}</div>
</div>
