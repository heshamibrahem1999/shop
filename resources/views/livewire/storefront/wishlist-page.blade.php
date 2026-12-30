<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Your account') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Saved items') }}</h1>
    <p class="mt-2 text-sm text-slate-500">{{ $products->count() }} {{ __(Str::plural('product', $products->count())) }} saved for later.</p>

    @error('cart')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    @if ($products->isEmpty())
        <section class="empty-state mt-10">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('Nothing saved yet') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('Tap the heart on any product and it will wait for you here.') }}</p>
            <a href="{{ route('products.index') }}" class="btn btn-primary mt-6">{{ __('Browse products') }}</a>
        </section>
    @else
        <div class="mt-8 space-y-4">
            @foreach ($products as $product)
                <article wire:key="wishlist-{{ $product->public_id }}" class="card flex flex-wrap items-center gap-4 p-5">
                    @if ($product->imageUrl())
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="h-20 w-20 rounded-2xl bg-slate-50 object-contain p-2">
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold text-slate-950">
                            <a href="{{ route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug]) }}" class="transition hover:text-brand-700">{{ $product->name }}</a>
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            <a href="{{ route('store.show', ['slug' => $product->vendor->slug]) }}" class="font-medium transition hover:text-brand-700">{{ $product->vendor->name }}</a>
                            · {{ $product->isInStock() ? 'In stock' : 'Out of stock' }}
                            @if ($product->reviewsCount() > 0)
                                · ★ {{ number_format($product->averageRating(), 1) }} ({{ $product->reviewsCount() }})
                            @endif
                        </p>
                        <p class="mt-2 font-bold text-brand-800">{{ $product->formattedEffectivePrice() }}
                            @if ($product->formattedWasPrice()) <del class="ms-1 font-normal text-slate-400">{{ $product->formattedWasPrice() }}</del> @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="moveToCart({{ $product->getKey() }})" @disabled(! $product->isInStock()) class="btn btn-primary min-h-10 px-4 py-2">{{ __('Add to cart') }}</button>
                        <button type="button" wire:click="remove({{ $product->getKey() }})" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Remove') }}</button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
