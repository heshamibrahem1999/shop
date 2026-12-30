<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Reviews') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex flex-wrap gap-2">
            @foreach ([['', __('All')], ['visible', __('Visible').' ('.$visibleCount.')'], ['hidden', __('Hidden').' ('.$hiddenCount.')']] as [$value, $label])
                <button type="button" wire:click="$set('visibility', '{{ $value }}')" @class([
                    'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                    'bg-slate-950 text-white' => $visibility === $value,
                    'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $visibility !== $value,
                ])>{{ $label }}</button>
            @endforeach
        </div>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search product, buyer or text') }}"
            class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:ms-auto sm:max-w-xs">
    </div>

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($reviews as $review)
                <li wire:key="admin-review-{{ $review->getKey() }}" class="flex flex-col gap-4 p-5 lg:flex-row">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-amber-500" aria-label="{{ __('Rated :rating out of 5', ['rating' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                            <span class="font-semibold text-slate-950">{{ $review->product->name }}</span>
                            <span class="text-sm text-slate-500">by {{ $review->product->vendor->name }}</span>
                            @if ($review->is_hidden)
                                <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">{{ __('Hidden') }}</span>
                            @endif
                        </div>
                        @if ($review->title)
                            <p class="mt-2 font-semibold text-slate-900">{{ $review->title }}</p>
                        @endif
                        <p class="mt-1 leading-7 text-slate-600">{{ $review->body }}</p>
                        <p class="mt-2 text-xs text-slate-400">{{ $review->user->name }} ({{ $review->user->email }}) · {{ $review->created_at->translatedFormat('M j, Y') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2 lg:flex-col">
                        @if ($review->is_hidden)
                            <button type="button" wire:click="unhide('{{ $review->public_id }}')" wire:confirm="{{ __('Restore this review to the product page?') }}"
                                class="rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Unhide') }}</button>
                        @else
                            <button type="button" wire:click="hide('{{ $review->public_id }}')" wire:confirm="{{ __('Hide this review? It will leave the product page and the rating average.') }}"
                                class="rounded-2xl border border-amber-300 px-4 py-2.5 text-sm font-semibold text-amber-800 transition hover:bg-amber-50">{{ __('Hide') }}</button>
                        @endif
                        <button type="button" wire:click="delete('{{ $review->public_id }}')" wire:confirm="{{ __('Delete this review permanently?') }}"
                            class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Delete') }}</button>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">{{ __('No reviews match this filter.') }}</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $reviews->links() }}</div>
</div>
