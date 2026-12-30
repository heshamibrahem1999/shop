<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        ← My stores
    </a>

    <div class="mt-6 flex flex-col justify-between gap-5 sm:flex-row sm:items-start">
        <div>
            <p class="text-sm font-semibold text-orange-600">Seller workspace</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">{{ $vendor->name }}</h1>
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
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Store status</p>
            <p class="mt-3 text-xl font-semibold text-slate-950">{{ str($vendor->status->value)->headline() }}</p>
            <p class="mt-1 text-xs text-slate-500">Current marketplace review state</p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Active team members</p>
            <p class="mt-3 text-xl font-semibold text-slate-950">{{ $vendor->active_members_count }}</p>
            <p class="mt-1 text-xs text-slate-500">Users with an active store membership</p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Default currency</p>
            <p class="mt-3 text-xl font-semibold text-slate-950">{{ $vendor->default_currency ?: 'Not set' }}</p>
            <p class="mt-1 text-xs text-slate-500">Store-level currency preference</p>
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.3fr_0.7fr]">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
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
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-orange-50 text-sm font-bold text-orange-700">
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

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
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

    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-950">Marketplace tools</h2>
        <p class="mt-1 text-sm text-slate-500">Tools for running your store on Shop.</p>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('vendor.products.index', ['vendor' => $vendor->public_id]) }}" class="rounded-xl border border-orange-200 bg-orange-50 p-4 transition hover:border-orange-300">
                <p class="font-semibold text-slate-800">Products</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Add and manage the products in your catalog.</p>
                <span class="mt-3 inline-flex rounded-full bg-orange-500 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->products_count }} {{ Str::plural('product', $vendor->products_count) }}</span>
            </a>
            <a href="{{ route('vendor.orders.index', ['vendor' => $vendor->public_id]) }}" class="rounded-xl border border-orange-200 bg-orange-50 p-4 transition hover:border-orange-300">
                <p class="font-semibold text-slate-800">Orders</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Confirm, ship and deliver buyer orders.</p>
                <span class="mt-3 inline-flex rounded-full bg-orange-500 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->orders_count }} {{ Str::plural('order', $vendor->orders_count) }}</span>
            </a>
            <a href="{{ route('vendor.reviews.index', ['vendor' => $vendor->public_id]) }}" class="rounded-xl border border-orange-200 bg-orange-50 p-4 transition hover:border-orange-300">
                <p class="font-semibold text-slate-800">Reviews</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">What buyers said after receiving your products.</p>
            </a>
            <a href="{{ route('vendor.team.index', ['vendor' => $vendor->public_id]) }}" class="rounded-xl border border-orange-200 bg-orange-50 p-4 transition hover:border-orange-300">
                <p class="font-semibold text-slate-800">Team settings</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Invite teammates and manage their roles and access.</p>
                <span class="mt-3 inline-flex rounded-full bg-orange-500 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->active_members_count }} active</span>
            </a>
            @foreach ([
                ['Inventory', 'Stock quantities are set on each product.'],
            ] as $tool)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="font-semibold text-slate-800">{{ $tool[0] }}</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ $tool[1] }}</p>
                    <span class="mt-3 inline-flex rounded-full bg-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-600">Coming soon</span>
                </div>
            @endforeach
        </div>
    </section>
</div>
