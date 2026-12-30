<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#047857">
    <meta name="description" content="Shop — a multi-vendor marketplace. Browse products, flash deals and local stores, pay cash on delivery.">

    <title>{{ $title ?? config('app.name', 'Shop') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-brand-800 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Skip to content
    </a>

    <div class="bg-brand-900 text-brand-50">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-6 gap-y-1 px-4 py-2 text-center text-xs font-semibold sm:justify-between sm:px-6 lg:px-8">
            <p>Cash on delivery · Flash deals every week</p>
            <p class="hidden sm:block">
                <a href="{{ route('register', ['type' => 'seller']) }}" class="underline decoration-accent-400 decoration-2 underline-offset-4 transition hover:text-white">Open your store on Shop</a>
            </p>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-[0_4px_24px_rgba(15,45,30,0.05)] backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="Shop home">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-700 text-white shadow-sm" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none"><path d="M5 8h14l-1.2 11a2 2 0 0 1-2 1.8H8.2a2 2 0 0 1-2-1.8L5 8Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.5 10V6.5a3.5 3.5 0 0 1 7 0V10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </span>
                <span class="text-2xl font-extrabold tracking-tight text-slate-950">Shop<span class="text-brand-600">.</span></span>
            </a>

            <form method="GET" action="{{ route('products.index') }}" role="search" class="order-3 flex w-full min-w-0 flex-1 items-center lg:order-none lg:w-auto">
                <label for="site-search" class="sr-only">Search products</label>
                <div class="relative w-full max-w-xl">
                    <svg viewBox="0 0 24 24" class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    <input id="site-search" type="search" name="q" value="{{ request('q') }}"
                        placeholder="Search products, categories and stores…"
                        class="w-full rounded-full border border-slate-300 bg-slate-50 py-2.5 pr-24 pl-11 text-sm outline-none transition placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:ring-4 focus:ring-brand-100">
                    <button type="submit" class="absolute top-1/2 right-1.5 -translate-y-1/2 rounded-full bg-brand-700 px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-brand-800">
                        Search
                    </button>
                </div>
            </form>

            <nav aria-label="Main navigation" class="ml-auto flex items-center gap-1 sm:gap-2">
                {{-- Wishlist slot: saved-items UI lands with buyer extras. --}}
                <span class="nav-link cursor-default text-slate-400 hover:bg-transparent hover:text-slate-400" title="Saved items are coming soon" aria-label="Saved items, coming soon">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><path d="M12 20.5C7 16.5 3.5 13.3 3.5 9.6A4.6 4.6 0 0 1 8.1 5c1.6 0 3 .8 3.9 2A4.6 4.6 0 0 1 15.9 5a4.6 4.6 0 0 1 4.6 4.6c0 3.7-3.5 6.9-8.5 10.9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                    <span class="hidden xl:inline">Saved</span>
                </span>

                <a href="{{ route('cart.index') }}" class="nav-link relative" aria-label="Cart, {{ app(\App\Application\Ordering\CartService::class)->count() }} items">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><path d="M3 4h2l2.2 11a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 1.9-1.4L22 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.4" fill="currentColor"/><circle cx="18" cy="20" r="1.4" fill="currentColor"/></svg>
                    <span class="hidden sm:inline">Cart</span>
                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-accent-400 px-1.5 py-0.5 text-xs font-extrabold text-slate-950">{{ app(\App\Application\Ordering\CartService::class)->count() }}</span>
                </a>

                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="nav-link">Admin</a>
                    @endif
                    @if (auth()->user()->isSeller() || auth()->user()->hasActiveVendorMembership())
                        <a href="{{ route('vendor.index') }}" class="nav-link">My stores</a>
                        <a href="{{ route('vendor.create') }}" class="nav-link hidden md:inline-flex">Create a store</a>
                    @else
                        <a href="{{ route('products.index') }}" class="nav-link hidden md:inline-flex">Products</a>
                        <a href="{{ route('orders.index') }}" class="nav-link">My orders</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary min-h-10 px-4 py-2">Sign out</button>
                    </form>
                @else
                    <a href="{{ route('register', ['type' => 'seller']) }}" class="nav-link hidden md:inline-flex">Sell on Shop</a>
                    <a href="{{ route('login') }}" class="nav-link">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary min-h-10 px-4 py-2">Create account</a>
                @endauth
            </nav>
        </div>

        <nav aria-label="Categories" class="border-t border-slate-100">
            <div class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4 py-1.5 sm:px-6 lg:px-8">
                <a href="{{ route('products.index') }}" class="nav-link shrink-0">All products</a>
                <a href="{{ route('products.index', ['deals' => 1]) }}" class="nav-link shrink-0 font-bold text-brand-800">
                    <span aria-hidden="true">⚡</span> Flash deals
                </a>
                @foreach (\App\Domain\Catalog\Models\Category::query()->active()->orderBy('sort_order')->orderBy('name')->limit(8)->get() as $navCategory)
                    <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="nav-link shrink-0">{{ $navCategory->name }}</a>
                @endforeach
            </div>
        </nav>
    </header>

    @if (session()->has('status'))
        <div class="mx-auto w-full max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
            <div role="status" class="rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-900">
                {{ session('status') }}
            </div>
        </div>
    @endif

    <main id="main-content" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-16 text-brand-100" style="background-color:#022c22">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            <div>
                <p class="text-2xl font-extrabold tracking-tight text-white">Shop<span class="text-accent-400">.</span></p>
                <p class="mt-3 max-w-xs text-sm leading-6 text-brand-100/80">
                    Your everyday marketplace for everything you love — from local stores, with cash on delivery.
                </p>
            </div>
            <nav aria-label="Shop">
                <h2 class="text-sm font-extrabold tracking-wide text-white uppercase">Shop</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('products.index') }}" class="transition hover:text-white">All products</a></li>
                    <li><a href="{{ route('products.index', ['deals' => 1]) }}" class="transition hover:text-white">Flash deals</a></li>
                    <li><a href="{{ route('cart.index') }}" class="transition hover:text-white">Your cart</a></li>
                </ul>
            </nav>
            <nav aria-label="Sell">
                <h2 class="text-sm font-extrabold tracking-wide text-white uppercase">Sell</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('register', ['type' => 'seller']) }}" class="transition hover:text-white">Open a store</a></li>
                    <li><a href="{{ route('vendor.index') }}" class="transition hover:text-white">Seller workspace</a></li>
                    <li><a href="{{ route('login', ['type' => 'seller']) }}" class="transition hover:text-white">Seller sign in</a></li>
                </ul>
            </nav>
            <nav aria-label="Account">
                <h2 class="text-sm font-extrabold tracking-wide text-white uppercase">Account</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('orders.index') }}" class="transition hover:text-white">My orders</a></li>
                    <li><a href="{{ route('login') }}" class="transition hover:text-white">Sign in</a></li>
                    <li><a href="{{ route('register') }}" class="transition hover:text-white">Create account</a></li>
                </ul>
            </nav>
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-xs text-brand-100/70 sm:px-6 lg:px-8">
                <p>© {{ date('Y') }} Shop Marketplace. All rights reserved.</p>
                <p>Pay cash on delivery · Prices include store offers</p>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
