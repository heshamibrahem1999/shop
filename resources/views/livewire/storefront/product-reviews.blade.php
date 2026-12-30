<section class="shop-section" aria-labelledby="reviews-title">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-wrap items-baseline gap-3">
            <h2 id="reviews-title" class="text-2xl font-bold tracking-tight text-slate-950">Customer reviews</h2>
            @if ($reviewsCount > 0)
                <p class="text-sm font-semibold text-amber-600">
                    ★ {{ number_format($averageRating, 1) }}
                    <span class="font-normal text-slate-500">({{ $reviewsCount }} {{ Str::plural('review', $reviewsCount) }})</span>
                </p>
            @endif
        </div>

        @if (session()->has('status'))
            <div role="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        @error('review')
            <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
        @enderror

        <ul class="mt-6 divide-y divide-slate-100">
            @forelse ($reviews as $review)
                <li wire:key="review-{{ $review->getKey() }}" class="py-5 first:pt-0">
                    <p class="text-amber-500" aria-label="Rated {{ $review->rating }} out of 5">
                        {{ str_repeat('★', $review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $review->rating) }}</span>
                    </p>
                    @if ($review->title)
                        <p class="mt-2 font-semibold text-slate-950">{{ $review->title }}</p>
                    @endif
                    <p class="mt-1 leading-7 text-slate-600">{{ $review->body }}</p>
                    <p class="mt-2 text-xs text-slate-400">{{ $review->user->name }} · Verified purchase · {{ $review->created_at->format('M j, Y') }}</p>
                </li>
            @empty
                <li class="py-2 text-sm text-slate-500">No reviews yet. Buyers who receive this product can be the first to review it.</li>
            @endforelse
        </ul>

        <div class="mt-8 border-t border-slate-100 pt-6">
            @if (! $isSignedIn)
                <p class="text-sm text-slate-600">
                    <a href="{{ route('login') }}" class="font-semibold text-orange-600 hover:text-orange-700">Sign in</a>
                    to review a product you have received.
                </p>
            @elseif (! $canReview)
                <p class="text-sm text-slate-600">Reviews are open to buyers once their order containing this product has been delivered.</p>
            @else
                <h3 class="text-lg font-semibold text-slate-950">{{ $hasReview ? 'Edit your review' : 'Write a review' }}</h3>
                <form wire:submit="submit" class="mt-4 space-y-4">
                    <fieldset>
                        <legend class="mb-1.5 text-sm font-medium text-slate-700">Your rating</legend>
                        <div class="flex gap-2">
                            @for ($star = 1; $star <= 5; $star++)
                                <button type="button" wire:click="$set('rating', {{ $star }})"
                                    aria-label="{{ $star }} {{ Str::plural('star', $star) }}" aria-pressed="{{ $rating === $star ? 'true' : 'false' }}"
                                    class="text-3xl leading-none transition {{ $star <= $rating ? 'text-amber-500' : 'text-slate-300 hover:text-amber-400' }}">★</button>
                            @endfor
                        </div>
                        @error('rating') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </fieldset>
                    <div>
                        <label for="review-title" class="mb-1.5 block text-sm font-medium text-slate-700">Title <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="review-title" type="text" wire:model="title" maxlength="150"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                            placeholder="Sum it up in a line">
                        @error('title') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="review-body" class="mb-1.5 block text-sm font-medium text-slate-700">Review</label>
                        <textarea id="review-body" wire:model="body" rows="4" maxlength="3000" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                            placeholder="How was the quality, delivery and value?"></textarea>
                        @error('body') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled"
                        class="rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60">
                        {{ $hasReview ? 'Save review' : 'Publish review' }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</section>
