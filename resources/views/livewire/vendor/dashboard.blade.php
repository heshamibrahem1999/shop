<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        ← My stores
    </a>

    <div class="mt-6 flex flex-col justify-between gap-5 sm:flex-row sm:items-start">
        <div>
            <p class="eyebrow">Seller workspace</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ $vendor->name }}</h1>
            <p class="mt-2 text-sm text-slate-500">shop/{{ $vendor->slug }}</p>
        </div>

        <span @class([
            'inline-flex w-fit rounded-full px-3 py-1.5 text-sm font-semibold',
            'bg-emerald-50 text-emerald-700' => $vendor->status->value === 'active',
            'bg-amber-50 text-amber-700' => $vendor->status->value === 'pending',
            'bg-red-50 text-red-700' => in_array($vendor->status->value, ['suspended', 'rejected'], true),
        ])>
            {{ str($vendor->status->value)->headline() }}
        </span>
    </div>

    @if ($vendor->status->value === 'pending')
        <div role="status" class="mt-7 rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <h2 class="font-semibold text-amber-950">Your store is awaiting review</h2>
            <p class="mt-1 text-sm leading-6 text-amber-900">
                Your seller workspace is ready. Shop administration must approve your store before public selling is enabled.
            </p>
        </div>
    @elseif ($vendor->status->value === 'suspended')
        <div role="alert" class="mt-7 rounded-2xl border border-red-200 bg-red-50 p-5">
            <h2 class="font-semibold text-red-950">This store is suspended</h2>
            <p class="mt-1 text-sm leading-6 text-red-900">Store operations are currently restricted. Contact Shop support for more information.</p>
        </div>
    @elseif ($vendor->status->value === 'rejected')
        <div role="alert" class="mt-7 rounded-2xl border border-red-200 bg-red-50 p-5">
            <h2 class="font-semibold text-red-950">This store application was not approved</h2>
            <p class="mt-1 text-sm leading-6 text-red-900">Contact Shop support if you need clarification about the review decision.</p>
        </div>
    @endif

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <section class="stat-card">
            <p class="stat-card__label">Store status</p>
            <p class="stat-card__value">{{ str($vendor->status->value)->headline() }}</p>
            <p class="mt-1 text-xs text-slate-500">Current marketplace review state</p>
        </section>

        <section class="stat-card">
            <p class="stat-card__label">Active team members</p>
            <p class="stat-card__value">{{ $vendor->active_members_count }}</p>
            <p class="mt-1 text-xs text-slate-500">Users with an active store membership</p>
        </section>

        <section class="stat-card">
            <p class="stat-card__label">Default currency</p>
            <p class="stat-card__value">{{ $vendor->default_currency ?: 'Not set' }}</p>
            <p class="mt-1 text-xs text-slate-500">Store-level currency preference</p>
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.3fr_0.7fr]">
        <section class="card p-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-950">Store team</h2>
                    <p class="mt-1 text-sm text-slate-500">People who currently have access to this store.</p>
                </div>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                    {{ $vendor->active_members_count }} active
                </span>
            </div>

            <ul class="mt-5 divide-y divide-slate-100">
                @forelse ($vendor->memberships as $membership)
                    <li wire:key="membership-{{ $membership->id }}" class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-800">
                            {{ mb_strtoupper(mb_substr($membership->user->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $membership->user->name }}</p>
                            <p class="text-xs text-slate-500">{{ $membership->joined_at?->format('M j, Y') ? 'Joined '.$membership->joined_at->format('M j, Y') : 'Active member' }}</p>
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">No active team members found.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-6">
            <h2 class="text-lg font-semibold text-slate-950">Store information</h2>
            <dl class="mt-5 space-y-4 text-sm">
                <div>
                    <dt class="text-slate-500">Legal business name</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $vendor->legal_name ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Contact email</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $vendor->email ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Phone</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $vendor->phone ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Created</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $vendor->created_at?->format('M j, Y') }}</dd>
                </div>
            </dl>
        </section>
    </div>

    @if ($lowStockProducts->isNotEmpty())
        <section class="mt-8 rounded-3xl border border-amber-200 bg-amber-50 p-6" aria-labelledby="low-stock-title">
            <h2 id="low-stock-title" class="text-lg font-semibold text-amber-950">Low stock alerts ({{ $lowStockProducts->count() }})</h2>
            <p class="mt-1 text-sm text-amber-900">These products are at or below their alert level.</p>
            <ul class="mt-4 divide-y divide-amber-200/70">
                @foreach ($lowStockProducts as $lowStockProduct)
                    <li wire:key="low-stock-{{ $lowStockProduct->public_id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span class="font-semibold text-amber-950">{{ $lowStockProduct->name }}</span>
                        <span class="text-sm text-amber-900">
                            {{ $lowStockProduct->stock_quantity }} left · alert at {{ $lowStockProduct->effectiveLowStockThreshold() }}
                            <a href="{{ route('vendor.products.edit', ['vendor' => $vendor->public_id, 'product' => $lowStockProduct->public_id]) }}" class="ml-2 font-semibold text-brand-800 underline underline-offset-2">Restock</a>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-8 card p-6">
        <h2 class="text-lg font-semibold text-slate-950">Marketplace tools</h2>
        <p class="mt-1 text-sm text-slate-500">Tools for running your store on Shop.</p>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('vendor.products.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">Products</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Add and manage the products in your catalog.</p>
                <span class="mt-3 inline-flex rounded-full bg-brand-700 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->products_count }} {{ Str::plural('product', $vendor->products_count) }}</span>
            </a>
            <a href="{{ route('vendor.orders.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">Orders</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Confirm, ship and deliver buyer orders.</p>
                <span class="mt-3 inline-flex rounded-full bg-brand-700 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->orders_count }} {{ Str::plural('order', $vendor->orders_count) }}</span>
            </a>
            <a href="{{ route('vendor.reviews.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">Reviews</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">What buyers said after receiving your products.</p>
            </a>
            <a href="{{ route('vendor.team.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">Team settings</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Invite teammates and manage their roles and access.</p>
                <span class="mt-3 inline-flex rounded-full bg-brand-700 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->active_members_count }} active</span>
            </a>
            <a href="{{ route('vendor.reports.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">Sales reports</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Revenue, orders and top products by day, week or month, with CSV exports.</p>
            </a>
            <a href="{{ route('vendor.shipping.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">Shipping &amp; stock alerts</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Delivery zones by governorate and city, free-over thresholds and low-stock levels.</p>
                @if ($lowStockProducts->isNotEmpty())
                    <span class="mt-3 inline-flex rounded-full bg-amber-400 px-2 py-1 text-[11px] font-semibold text-slate-950">{{ $lowStockProducts->count() }} low stock</span>
                @endif
            </a>
            <a href="{{ route('store.show', ['slug' => $vendor->slug]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">Public storefront</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">See your store the way shoppers see it.</p>
            </a>
        </div>
    </section>
</div>
