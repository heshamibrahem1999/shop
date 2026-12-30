<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">{{ __('← :name dashboard', ['name' => $vendor->name]) }}</a>

    <div class="mt-6 flex flex-wrap items-baseline gap-3">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Customer reviews') }}</h1>
        @if ($reviewsCount > 0)
            <p class="text-sm font-semibold text-amber-600">★ {{ number_format($averageRating, 1) }} <span class="font-normal text-slate-500">across {{ $reviewsCount }} {{ __(Str::plural('review', $reviewsCount)) }}</span></p>
        @endif
    </div>
    <p class="mt-2 text-sm text-slate-500">{{ __('Reviews buyers left after receiving your products. Hidden reviews were removed by marketplace moderation and do not count toward your rating.') }}</p>

    <section class="mt-8 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($reviews as $review)
                <li wire:key="vendor-review-{{ $review->getKey() }}" class="p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-amber-500" aria-label="{{ __('Rated :rating out of 5', ['rating' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                        <span class="font-semibold text-slate-950">{{ $review->product->name }}</span>
                        @if ($review->is_hidden)
                            <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">{{ __('Hidden by moderation') }}</span>
                        @endif
                    </div>
                    @if ($review->title)
                        <p class="mt-2 font-semibold text-slate-900">{{ $review->title }}</p>
                    @endif
                    <p class="mt-1 leading-7 text-slate-600">{{ $review->body }}</p>
                    <p class="mt-2 text-xs text-slate-400">{{ $review->user->name }} · {{ $review->created_at->translatedFormat('M j, Y') }}</p>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">{{ __('No reviews yet. They appear here after buyers receive their orders.') }}</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $reviews->links() }}</div>
</div>
