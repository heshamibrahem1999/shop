<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('admin.categories.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">← Categories</a>

    <div class="mt-6">
        <p class="text-sm font-semibold text-orange-600">Administration</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">{{ $category ? 'Edit category' : 'Add category' }}</h1>
    </div>

    <form wire:submit="save" class="mt-8 space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Name</label>
                <input id="name" type="text" wire:model.live.debounce.300ms="name" maxlength="120" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="Electronics">
                @error('name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-700">URL identifier</label>
                <input id="slug" type="text" wire:model="slug" maxlength="140" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="electronics">
                <p class="mt-1.5 text-xs text-slate-500">Use lowercase letters, numbers and hyphens.</p>
                @error('slug') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="parent_id" class="mb-1.5 block text-sm font-medium text-slate-700">Parent category <span class="font-normal text-slate-400">(optional)</span></label>
                <select id="parent_id" wire:model="parent_id"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                    <option value="">Top level</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                    @endforeach
                </select>
                @error('parent_id') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sort_order" class="mb-1.5 block text-sm font-medium text-slate-700">Sort order</label>
                <input id="sort_order" type="number" min="0" wire:model="sort_order" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                <p class="mt-1.5 text-xs text-slate-500">Lower numbers appear first.</p>
                @error('sort_order') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="image" class="mb-1.5 block text-sm font-medium text-slate-700">Image <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="image" type="file" wire:model="image" accept="image/*"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-700 focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @if ($image)
                    <img src="{{ $image->temporaryUrl() }}" alt="" class="mt-3 h-24 w-24 rounded-xl object-cover">
                @elseif ($category?->imageUrl())
                    <img src="{{ $category->imageUrl() }}" alt="" class="mt-3 h-24 w-24 rounded-xl object-cover">
                    <label class="mt-3 flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model="remove_image" class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                        Remove current image
                    </label>
                @endif
                @error('image') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-end pb-1">
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                    Active on the storefront
                </label>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</a>
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="save">{{ $category ? 'Save changes' : 'Create category' }}</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</div>
