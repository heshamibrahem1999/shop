    <footer class="mt-16 text-brand-100" style="background-color:#022c22">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            <div>
                <x-storefront.logo tone="light" />
                <p class="mt-3 max-w-xs text-sm leading-6 text-brand-100/80">
                    {{ __('Your everyday marketplace for everything you love — from local stores, with cash on delivery.') }}
                </p>
            </div>
            <nav aria-label="{{ __('Shop') }}">
                <h2 class="text-sm font-extrabold tracking-wide text-white uppercase">Shop</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('products.index') }}" class="transition hover:text-white">{{ __('All products') }}</a></li>
                    <li><a href="{{ route('products.index', ['deals' => 1]) }}" class="transition hover:text-white">{{ __('Flash deals') }}</a></li>
                    <li><a href="{{ route('cart.index') }}" class="transition hover:text-white">{{ __('Your cart') }}</a></li>
                </ul>
            </nav>
            <nav aria-label="{{ __('Sell') }}">
                <h2 class="text-sm font-extrabold tracking-wide text-white uppercase">{{ __('Sell') }}</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('register', ['type' => 'seller']) }}" class="transition hover:text-white">{{ __('Open a store') }}</a></li>
                    <li><a href="{{ route('vendor.index') }}" class="transition hover:text-white">{{ __('Seller workspace') }}</a></li>
                    <li><a href="{{ route('login', ['type' => 'seller']) }}" class="transition hover:text-white">{{ __('Seller sign in') }}</a></li>
                </ul>
            </nav>
            <nav aria-label="{{ __('Account') }}">
                <h2 class="text-sm font-extrabold tracking-wide text-white uppercase">{{ __('Account') }}</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('orders.index') }}" class="transition hover:text-white">{{ __('My orders') }}</a></li>
                    <li><a href="{{ route('wishlist.index') }}" class="transition hover:text-white">{{ __('Saved items') }}</a></li>
                    <li><a href="{{ route('notifications.index') }}" class="transition hover:text-white">{{ __('Notifications') }}</a></li>
                    <li><a href="{{ route('compare.index') }}" class="transition hover:text-white">{{ __('Compare products') }}</a></li>
                    <li><a href="{{ route('login') }}" class="transition hover:text-white">{{ __('Sign in') }}</a></li>
                    <li><a href="{{ route('register') }}" class="transition hover:text-white">{{ __('Create account') }}</a></li>
                </ul>
            </nav>
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-xs text-brand-100/70 sm:px-6 lg:px-8">
                <p>© {{ date('Y') }} Shop Marketplace. All rights reserved.</p>
                <p>{{ __('Pay cash on delivery · Prices include store offers') }}</p>
            </div>
        </div>
    </footer>
