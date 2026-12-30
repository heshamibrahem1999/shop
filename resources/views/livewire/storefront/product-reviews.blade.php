<section class="shop-section" aria-labelledby="reviews-title">
    <div class="card p-6 md:p-8">
        <div class="flex flex-wrap items-baseline gap-3">
            <h2 id="reviews-title" class="text-2xl font-extrabold tracking-tight text-slate-950">{{ __('Customer reviews') }}</h2>
            @if ($reviewsCount > 0)
                <p class="text-sm font-semibold text-amber-600">
                    ★ {{ number_format($averageRating, 1) }}
                    <span class="font-normal text-slate-500">({{ $reviewsCount }} {{ __(Str::plural('review', $reviewsCount)) }})</span>
                </p>
            @endif
        </div>

        @if (session()->has('status'))
            <div role="status" class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        @error('review')
            <div role="alert" class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
        @enderror

        <ul class="mt-6 divide-y divide-slate-100">
            @forelse ($reviews as $review)
                <li wire:key="review-{{ $review->getKey() }}" class="py-5 first:pt-0">
                    <p class="text-amber-500" aria-label="{{ __('Rated :rating out of 5', ['rating' => $review->rating]) }}">
                        {{ str_repeat('★', $review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $review->rating) }}</span>
                    </p>
                    @if ($review->title)
                        <p class="mt-2 font-semibold text-slate-950">{{ $review->title }}</p>
                    @endif
                    <p class="mt-1 leading-7 text-slate-600">{{ $review->body }}</p>
                    <p class="mt-2 text-xs text-slate-400">{{ $review->user->name }} · Verified purchase · {{ $review->created_at->translatedFormat('M j, Y') }}</p>
                </li>
            @empty
                <li class="py-2 text-sm text-slate-500">{{ __('No reviews yet. Buyers who receive this product can be the first to review it.') }}</li>
            @endforelse
        </ul>

        <div class="mt-8 border-t border-slate-100 pt-6">
            @if (! $isSignedIn)
                <p class="text-sm text-slate-600">
                    <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800">{{ __('Sign in') }}</a>
                    {{ __('to review a product you have received.') }}
                </p>
            @elseif (! $canReview)
                <p class="text-sm text-slate-600">{{ __('Reviews are open to buyers once their order containing this product has been delivered.') }}</p>
            @else
                <h3 class="text-lg font-semibold text-slate-950">{{ $hasReview ? 'Edit your review' : 'Write a review' }}</h3>
                <form wire:submit="submit" class="mt-4 space-y-4">
                    <fieldset>
                        <legend class="mb-1.5 text-sm font-medium text-slate-700">{{ __('Your rating') }}</legend>
                        <div class="flex gap-2">
                            @for ($star = 1; $star <= 5; $star++)
                                <button type="button" wire:click="$set('rating', {{ $star }})"
                                    aria-label="{{ $star }} {{ __(Str::plural('star', $star)) }}" aria-pressed="{{ $rating === $star ? 'true' : 'false' }}"
                                    class="text-3xl leading-none transition {{ $star <= $rating ? 'text-amber-500' : 'text-slate-300 hover:text-amber-400' }}">★</button>
                            @endfor
                        </div>
                        @error('rating') <p class="field-error">{{ $message }}</p> @enderror
                    </fieldset>
                    <div>
                        <label for="review-title" class="label">{{ __('Title') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                        <input id="review-title" type="text" wire:model="title" maxlength="150"
                            class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                            placeholder="{{ __('Sum it up in a line') }}">
                        @error('title') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="review-body" class="label">{{ __('Review') }}</label>
                        <textarea id="review-body" wire:model="body" rows="4" maxlength="3000" required
                            class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100"
                            placeholder="{{ __('How was the quality, delivery and value?') }}"></textarea>
                        @error('body') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled"
                        class="rounded-full bg-brand-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-wait disabled:opacity-60">
                        {{ $hasReview ? 'Save review' : 'Publish review' }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</section>
