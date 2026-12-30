<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Product questions') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 flex gap-2">
        @foreach (['' => 'All questions', 'unanswered' => 'Unanswered', 'hidden' => 'Hidden'] as $value => $label)
            <button type="button" wire:click="$set('filter', '{{ $value }}')"
                @class([
                    'rounded-full px-4 py-2 text-sm font-semibold transition',
                    'bg-brand-700 text-white' => $filter === $value,
                    'border border-slate-200 bg-white text-slate-700 hover:border-brand-600' => $filter !== $value,
                ])>{{ __($label) }}</button>
        @endforeach
    </div>

    <section class="card mt-6 p-6">
        <ul class="divide-y divide-slate-100">
            @forelse ($questions as $item)
                <li wire:key="admin-question-{{ $item->getKey() }}" class="flex flex-wrap items-start justify-between gap-3 py-4">
                    <div class="min-w-0 max-w-3xl">
                        <p class="font-medium text-slate-900">{{ $item->question }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $item->product->name }} · {{ $item->product->vendor->name }} ·
                            {{ $item->user->name }} · {{ $item->created_at->translatedFormat('M j, Y') }}
                            @if ($item->is_hidden) <span class="badge bg-red-50 text-red-700 ms-1">{{ __('Hidden') }}</span> @endif
                            @unless ($item->answer) <span class="badge badge-deal ms-1">{{ __('Unanswered') }}</span> @endunless
                        </p>
                        @if ($item->answer)
                            <p class="mt-2 rounded-2xl bg-brand-50 px-4 py-3 text-sm text-slate-800">{{ $item->answer }}</p>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <button type="button" wire:click="toggleHidden({{ $item->getKey() }})" class="btn btn-secondary min-h-9 px-4 py-1.5">
                            {{ $item->is_hidden ? __('Unhide') : __('Hide') }}
                        </button>
                        <button type="button" wire:click="delete({{ $item->getKey() }})" wire:confirm="{{ __('Delete this question?') }}"
                            class="btn btn-danger min-h-9 px-4 py-1.5">{{ __('Delete') }}</button>
                    </div>
                </li>
            @empty
                <li class="py-4 text-sm text-slate-500">{{ __('No questions here.') }}</li>
            @endforelse
        </ul>
        <div class="mt-4">{{ $questions->links() }}</div>
    </section>
</div>
