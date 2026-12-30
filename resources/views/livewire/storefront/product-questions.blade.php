<section class="card mt-8 p-6 md:p-8" aria-labelledby="questions-title">
    <h2 id="questions-title" class="text-xl font-bold tracking-tight text-slate-950">{{ __('Questions & answers') }}</h2>

    @auth
        <form wire:submit="ask" class="mt-5">
            <label class="label" for="new-question">{{ __('Ask the store a question') }}</label>
            <textarea id="new-question" wire:model="question" rows="2" maxlength="1000"
                placeholder="{{ __('Type your question for the store…') }}" class="input"></textarea>
            @error('question') <p class="field-error">{{ $message }}</p> @enderror
            <button type="submit" class="btn btn-primary mt-3">{{ __('Post question') }}</button>
        </form>
    @else
        <p class="mt-4 text-sm text-slate-600">
            <a href="{{ route('login') }}" class="font-semibold text-brand-800 underline underline-offset-2">{{ __('Sign in') }}</a>
            {{ __('to ask the store a question.') }}
        </p>
    @endauth

    <ul class="mt-6 divide-y divide-slate-100">
        @forelse ($questions as $item)
            <li wire:key="question-{{ $item->getKey() }}" class="py-4">
                <p class="font-medium text-slate-900">{{ $item->question }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $item->user->name }} · {{ $item->created_at->translatedFormat('M j, Y') }}
                </p>
                @if ($item->answer)
                    <div class="mt-3 rounded-2xl bg-brand-50 px-4 py-3 text-sm leading-6 text-slate-800">
                        <p>{{ $item->answer }}</p>
                        <p class="mt-1 text-xs font-semibold text-brand-800">
                            {{ __('Answer from :store', ['store' => $product->vendor->name]) }}
                            @if ($item->answered_at) · {{ $item->answered_at->translatedFormat('M j, Y') }} @endif
                        </p>
                    </div>
                @elseif ($canAnswer)
                    <form wire:submit="answer({{ $item->getKey() }})" class="mt-3">
                        <label class="sr-only" for="answer-{{ $item->getKey() }}">{{ __('Your answer') }}</label>
                        <textarea id="answer-{{ $item->getKey() }}" wire:model="answers.{{ $item->getKey() }}" rows="2" maxlength="2000" class="input"
                            placeholder="{{ __('Write the store\'s answer…') }}"></textarea>
                        @error('answers.'.$item->getKey()) <p class="field-error">{{ $message }}</p> @enderror
                        <button type="submit" class="btn btn-secondary mt-2">{{ __('Post answer') }}</button>
                    </form>
                @else
                    <p class="mt-2 text-sm text-slate-500">{{ __('Waiting for the store to answer.') }}</p>
                @endif
            </li>
        @empty
            <li class="py-4 text-sm text-slate-500">{{ __('No questions yet. Ask the first one.') }}</li>
        @endforelse
    </ul>
</section>
