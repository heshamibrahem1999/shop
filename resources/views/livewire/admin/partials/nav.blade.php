<nav aria-label="Administration" class="mt-6 flex flex-wrap gap-2">
    @foreach ([
        ['admin.dashboard', 'Dashboard'],
        ['admin.vendors.index', 'Vendors'],
        ['admin.products.index', 'Products'],
        ['admin.categories.index', 'Categories'],
        ['admin.orders.index', 'Orders'],
        ['admin.reviews.index', 'Reviews'],
        ['admin.coupons.index', 'Coupons'],
    ] as [$routeName, $label])
        <a href="{{ route($routeName) }}" @class([
            'rounded-full px-4 py-2 text-sm font-semibold transition',
            'bg-slate-950 text-white' => request()->routeIs($routeName) || ($routeName !== 'admin.dashboard' && request()->routeIs(str_replace('.index', '.*', $routeName))),
            'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => ! request()->routeIs($routeName),
        ])>{{ $label }}</a>
    @endforeach
</nav>
