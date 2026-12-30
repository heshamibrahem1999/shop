<nav aria-label="{{ __('Administration') }}" class="scroll-row mt-6 flex flex-nowrap gap-2 overflow-x-auto pb-2">
    @foreach ([
        ['admin.dashboard', 'Dashboard'],
        ['admin.vendors.index', 'Vendors'],
        ['admin.products.index', 'Products'],
        ['admin.categories.index', 'Categories'],
        ['admin.orders.index', 'Orders'],
        ['admin.reviews.index', 'Reviews'],
        ['admin.coupons.index', 'Coupons'],
        ['admin.payouts.index', 'Payouts'],
        ['admin.gift-cards.index', 'Gift cards'],
        ['admin.questions.index', 'Questions'],
        ['admin.search-analytics.index', 'Search analytics'],
        ['admin.returns.index', 'Returns'],
        ['admin.audit.index', 'Audit log'],
        ['admin.search.index', 'Search'],
    ] as [$routeName, $label])
        <a href="{{ route($routeName) }}" @class([
            'shrink-0 rounded-full px-4 py-2 text-sm font-semibold whitespace-nowrap transition',
            'bg-brand-700 text-white shadow-sm' => request()->routeIs($routeName) || ($routeName !== 'admin.dashboard' && request()->routeIs(str_replace('.index', '.*', $routeName))),
            'border border-slate-200 bg-white text-slate-700 hover:border-brand-600 hover:text-brand-800' => ! request()->routeIs($routeName),
        ])>{{ __($label) }}</a>
    @endforeach
</nav>
