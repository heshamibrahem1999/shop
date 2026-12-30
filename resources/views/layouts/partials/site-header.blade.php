    <div class="bg-brand-900 text-brand-50">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-6 gap-y-1 px-4 py-2 text-center text-xs font-semibold sm:justify-between sm:px-6 lg:px-8">
            <p class="hidden sm:block">{{ __('Cash on delivery · Flash deals every week') }}</p>
            <x-locale-switcher />
            <p class="hidden sm:block">
                <a href="{{ route('register', ['type' => 'seller']) }}" class="underline decoration-accent-400 decoration-2 underline-offset-4 transition hover:text-white">{{ __('Open your store on Shop') }}</a>
            </p>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-[0_4px_24px_rgba(15,45,30,0.05)] backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2.5 sm:px-6 lg:px-8">
            <x-storefront.logo class="shrink-0" />

            <form method="GET" action="{{ route('products.index') }}" role="search" class="order-3 flex w-full min-w-0 basis-full items-center lg:order-none lg:w-auto lg:flex-1 lg:basis-auto"
                x-data="shopSearchSuggestions('{{ route('search.suggestions') }}')" x-on:click.outside="close()" x-on:keydown.escape="close()">
                <label for="home-search" class="sr-only">{{ __('Search products') }}</label>
                <div class="relative w-full max-w-md xl:max-w-xl">
                    <svg viewBox="0 0 24 24" class="pointer-events-none absolute top-1/2 start-4 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    <input id="home-search" type="search" name="q" value="{{ request('q') }}"
                        x-model="query" x-on:input="onInput()" x-on:focus="if (hasResults) open = true"
                        autocomplete="off" aria-autocomplete="list" aria-haspopup="listbox" aria-controls="site-search-suggestions" :aria-expanded="open"
                        placeholder="{{ __('Search products…') }}"
                        class="w-full rounded-full border border-slate-300 bg-slate-50 py-2.5 pe-24 ps-11 text-sm outline-none transition placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:ring-4 focus:ring-brand-100">
                    <button type="submit" class="absolute top-1/2 end-1.5 -translate-y-1/2 rounded-full bg-brand-700 px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-brand-800">
                        {{ __('Search') }}
                    </button>
                    <div id="site-search-suggestions" x-show="open && hasResults" x-cloak role="listbox" aria-label="{{ __('Search suggestions') }}"
                        class="absolute top-full right-0 left-0 z-50 mt-2 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_18px_50px_rgba(15,45,30,0.16)]">
                        <template x-for="product in products" :key="product.url">
                            <a :href="product.url" role="option" class="flex items-center gap-3 px-4 py-2.5 text-sm transition hover:bg-brand-50">
                                <img width="40" height="40" x-show="product.image" :src="product.image" alt="" class="h-10 w-10 rounded-xl bg-slate-50 object-contain p-1">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold text-slate-900" x-text="product.name"></span>
                                    <span class="block truncate text-xs text-slate-500" x-text="product.vendor"></span>
                                </span>
                                <span class="font-bold text-brand-800" x-text="product.price"></span>
                            </a>
                        </template>
                        <template x-for="category in categories" :key="category.url">
                            <a :href="category.url" role="option" class="flex items-center gap-3 px-4 py-2.5 text-sm transition hover:bg-brand-50">
                                <span class="badge badge-brand">{{ __('Category') }}</span>
                                <span class="font-semibold text-slate-900" x-text="category.name"></span>
                            </a>
                        </template>
                        <template x-for="vendor in vendors" :key="vendor.url">
                            <a :href="vendor.url" role="option" class="flex items-center gap-3 px-4 py-2.5 text-sm transition hover:bg-brand-50">
                                <span class="badge badge-brand">{{ __('Store') }}</span>
                                <span class="font-semibold text-slate-900" x-text="vendor.name"></span>
                            </a>
                        </template>
                    </div>
                </div>
            </form>

            <nav aria-label="{{ __('Main navigation') }}" class="ms-auto flex items-center gap-1 sm:gap-2">
                <a href="{{ route('wishlist.index') }}" class="nav-link relative hidden sm:inline-flex" aria-label="{{ auth()->check() ? __('Saved items, :count saved', ['count' => auth()->user()->wishlistItems()->count()]) : __('Saved items') }}">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><path d="M12 20.5C7 16.5 3.5 13.3 3.5 9.6A4.6 4.6 0 0 1 8.1 5c1.6 0 3 .8 3.9 2A4.6 4.6 0 0 1 15.9 5a4.6 4.6 0 0 1 4.6 4.6c0 3.7-3.5 6.9-8.5 10.9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                    <span class="hidden xl:inline">{{ __('Saved') }}</span>
                    @auth
                        @if (auth()->user()->wishlistItems()->count() > 0)
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-brand-700 px-1.5 py-0.5 text-xs font-extrabold text-white">{{ auth()->user()->wishlistItems()->count() }}</span>
                        @endif
                    @endauth
                </a>

                <a href="{{ route('compare.index') }}" class="nav-link relative hidden md:inline-flex" aria-label="{{ __('Compare products, :count in tray', ['count' => app(\App\Application\Storefront\CompareService::class)->count()]) }}">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><path d="M8 3v18M8 7 4.5 10.5M8 7l3.5 3.5M16 21V3M16 17l3.5-3.5M16 17l-3.5-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span class="hidden xl:inline">{{ __('Compare') }}</span>
                    @if (app(\App\Application\Storefront\CompareService::class)->count() > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-brand-700 px-1.5 py-0.5 text-xs font-extrabold text-white">{{ app(\App\Application\Storefront\CompareService::class)->count() }}</span>
                    @endif
                </a>

                @auth
                    <a href="{{ route('notifications.index') }}" class="nav-link relative" aria-label="{{ __('Notifications, :count unread', ['count' => auth()->user()->unreadNotifications()->count()]) }}">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><path d="M18 9a6 6 0 1 0-12 0c0 5-1.5 6.5-1.5 6.5h15S18 14 18 9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M10 19a2.2 2.2 0 0 0 4 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        <span class="hidden xl:inline">{{ __('Alerts') }}</span>
                        @if (auth()->user()->unreadNotifications()->count() > 0)
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-accent-400 px-1.5 py-0.5 text-xs font-extrabold text-slate-950">{{ auth()->user()->unreadNotifications()->count() }}</span>
                        @endif
                    </a>
                @endauth

                <a href="{{ route('cart.index') }}" class="nav-link relative" aria-label="{{ __('Cart, :count items', ['count' => app(\App\Application\Ordering\CartService::class)->count()]) }}">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><path d="M3 4h2l2.2 11a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 1.9-1.4L22 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.4" fill="currentColor"/><circle cx="18" cy="20" r="1.4" fill="currentColor"/></svg>
                    <span class="hidden sm:inline">{{ __('Cart') }}</span>
                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-accent-400 px-1.5 py-0.5 text-xs font-extrabold text-slate-950">{{ app(\App\Application\Ordering\CartService::class)->count() }}</span>
                </a>

                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="nav-link">{{ __('Admin') }}</a>
                    @endif
                    @if (auth()->user()->isSeller() || auth()->user()->hasActiveVendorMembership())
                        <a href="{{ route('vendor.index') }}" class="nav-link hidden sm:inline-flex">{{ __('My stores') }}</a>
                        <a href="{{ route('vendor.create') }}" class="nav-link hidden md:inline-flex">{{ __('Create a store') }}</a>
                    @else
                        <a href="{{ route('products.index') }}" class="nav-link hidden md:inline-flex">{{ __('Products') }}</a>
                        <a href="{{ route('orders.index') }}" class="nav-link hidden md:inline-flex">{{ __('My orders') }}</a>
                        <a href="{{ route('loyalty.index') }}" class="nav-link hidden md:inline-flex">{{ __('Points') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Sign out') }}</button>
                    </form>
                @else
                    <a href="{{ route('register', ['type' => 'seller']) }}" class="nav-link hidden md:inline-flex">{{ __('Sell on Shop') }}</a>
                    <a href="{{ route('login') }}" class="nav-link">{{ __('Sign in') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-primary hidden min-h-10 px-4 py-2 sm:inline-flex">{{ __('Create account') }}</a>
                @endauth
            </nav>
        </div>

        <nav aria-label="{{ __('Categories') }}" class="border-t border-slate-100">
            <div class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4 py-1.5 sm:px-6 lg:px-8">
                <a href="{{ route('products.index') }}" class="nav-link shrink-0">{{ __('All products') }}</a>
                <a href="{{ route('products.index', ['deals' => 1]) }}" class="nav-link shrink-0 font-bold text-brand-800">
                    <span aria-hidden="true">⚡</span> {{ __('Flash deals') }}
                </a>
                {{-- Plain arrays only: model objects do not survive unserializing from the database/file cache stores. --}}
                @foreach (app(\App\Application\Storefront\StorefrontCache::class)->remember('nav.categories', 3600, fn () => \App\Domain\Catalog\Models\Category::query()->active()->orderBy('sort_order')->orderBy('name')->limit(8)->get(['name', 'slug'])->map(fn ($category) => ['name' => $category->name, 'slug' => $category->slug])->all()) as $navCategory)
                    <a href="{{ route('products.index', ['category' => $navCategory['slug']]) }}" class="nav-link shrink-0">{{ $navCategory['name'] }}</a>
                @endforeach
            </div>
        </nav>
    </header>
