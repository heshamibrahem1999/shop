<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'Shop') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-bold tracking-tight text-slate-950">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-500 text-lg font-black text-white">S</span>
                <span>Shop</span>
            </a>

            <nav aria-label="Main navigation" class="flex items-center gap-3 text-sm font-medium sm:gap-5">
                <a href="{{ route('cart.index') }}" class="text-slate-600 transition hover:text-slate-950">
                    Cart
                    <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-orange-500 px-1.5 py-0.5 text-xs font-bold text-white">{{ app(\App\Application\Ordering\CartService::class)->count() }}</span>
                </a>
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="text-slate-600 transition hover:text-slate-950">
                            Admin
                        </a>
                    @endif
                    @if (auth()->user()->isSeller() || auth()->user()->hasActiveVendorMembership())
                        <a href="{{ route('vendor.index') }}" class="text-slate-600 transition hover:text-slate-950">
                            My stores
                        </a>
                        <a href="{{ route('vendor.create') }}" class="hidden text-slate-600 transition hover:text-slate-950 sm:inline">
                            Create a store
                        </a>
                    @else
                        <a href="{{ route('products.index') }}" class="hidden text-slate-600 transition hover:text-slate-950 sm:inline">
                            Products
                        </a>
                        <a href="{{ route('orders.index') }}" class="text-slate-600 transition hover:text-slate-950">
                            My orders
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                            Sign out
                        </button>
                    </form>
                @else
                    <a href="{{ route('register', ['type' => 'seller']) }}" class="hidden text-slate-600 transition hover:text-slate-950 sm:inline">
                        Sell on Shop
                    </a>
                    <a href="{{ route('login') }}" class="text-slate-600 transition hover:text-slate-950">
                        Sign in
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-orange-500 px-3 py-2 text-white transition hover:bg-orange-600">
                        Create account
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    @if (session()->has('status'))
        <div class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        </div>
    @endif

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6 text-xs text-slate-500 sm:px-6 lg:px-8">
            Shop Marketplace
        </div>
    </footer>

    @livewireScripts
</body>
</html>
