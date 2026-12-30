<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">
        {{ __('← My stores') }}
    </a>

    <div class="mt-6 flex flex-col justify-between gap-5 sm:flex-row sm:items-start">
        <div>
            <p class="eyebrow">{{ __('Seller workspace') }}</p>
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
            <h2 class="font-semibold text-amber-950">{{ __('Your store is awaiting review') }}</h2>
            <p class="mt-1 text-sm leading-6 text-amber-900">
                {{ __('Your seller workspace is ready. Shop administration must approve your store before public selling is enabled.') }}
            </p>
        </div>
    @elseif ($vendor->status->value === 'suspended')
        <div role="alert" class="mt-7 rounded-2xl border border-red-200 bg-red-50 p-5">
            <h2 class="font-semibold text-red-950">{{ __('This store is suspended') }}</h2>
            <p class="mt-1 text-sm leading-6 text-red-900">{{ __('Store operations are currently restricted. Contact Shop support for more information.') }}</p>
        </div>
    @elseif ($vendor->status->value === 'rejected')
        <div role="alert" class="mt-7 rounded-2xl border border-red-200 bg-red-50 p-5">
            <h2 class="font-semibold text-red-950">{{ __('This store application was not approved') }}</h2>
            <p class="mt-1 text-sm leading-6 text-red-900">{{ __('Contact Shop support if you need clarification about the review decision.') }}</p>
        </div>
    @endif

    @if ($vendor->isOnVacation())
        <div role="status" class="mt-7 rounded-2xl border border-sky-200 bg-sky-50 p-5">
            <h2 class="font-semibold text-sky-950">{{ __('Vacation mode is on') }}</h2>
            <p class="mt-1 text-sm leading-6 text-sky-900">
                {{ __('Your products are hidden from shoppers and cannot be ordered.') }}
                @if ($vendor->vacation_until)
                    {{ __('The store reopens on :date.', ['date' => $vendor->vacation_until->translatedFormat('M j, Y')]) }}
                @endif
            </p>
        </div>
    @endif

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <section class="stat-card">
            <p class="stat-card__label">{{ __('Products') }}</p>
            <p class="stat-card__value">{{ $vendor->products_count }}</p>
            <a href="{{ route('vendor.products.create', ['vendor' => $vendor->public_id]) }}" class="mt-2 inline-flex text-sm font-semibold text-brand-800 transition hover:text-brand-900">{{ __('+ Add product') }}</a>
        </section>

        <section class="stat-card">
            <p class="stat-card__label">{{ __('Orders') }}</p>
            <p class="stat-card__value">{{ $vendor->orders_count }}</p>
            <a href="{{ route('vendor.orders.index', ['vendor' => $vendor->public_id]) }}" class="mt-2 inline-flex text-sm font-semibold text-brand-800 transition hover:text-brand-900">{{ __('View orders') }}</a>
        </section>

        <section class="stat-card">
            <p class="stat-card__label">{{ __('Active team members') }}</p>
            <p class="stat-card__value">{{ $vendor->active_members_count }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('Users with an active store membership') }}</p>
        </section>

        <section class="stat-card">
            <p class="stat-card__label">{{ __('Default currency') }}</p>
            <p class="stat-card__value">{{ $vendor->default_currency ?: 'Not set' }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('Store-level currency preference') }}</p>
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.3fr_0.7fr]">
        <section class="card p-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-950">{{ __('Store team') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('People who currently have access to this store.') }}</p>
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
                            <p class="text-xs text-slate-500">{{ $membership->joined_at?->translatedFormat('M j, Y') ? 'Joined '.$membership->joined_at->translatedFormat('M j, Y') : 'Active member' }}</p>
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">{{ __('No active team members found.') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-6">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('Store information') }}</h2>
            <dl class="mt-5 space-y-4 text-sm">
                <div>
                    <dt class="text-slate-500">{{ __('Legal business name') }}</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $vendor->legal_name ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">{{ __('Contact email') }}</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $vendor->email ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">{{ __('Phone') }}</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $vendor->phone ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">{{ __('Created') }}</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $vendor->created_at?->translatedFormat('M j, Y') }}</dd>
                </div>
            </dl>
        </section>
    </div>

    @if ($lowStockProducts->isNotEmpty())
        <section class="mt-8 rounded-3xl border border-amber-200 bg-amber-50 p-6" aria-labelledby="low-stock-title">
            <h2 id="low-stock-title" class="text-lg font-semibold text-amber-950">Low stock alerts ({{ $lowStockProducts->count() }})</h2>
            <p class="mt-1 text-sm text-amber-900">{{ __('These products are at or below their alert level.') }}</p>
            <ul class="mt-4 divide-y divide-amber-200/70">
                @foreach ($lowStockProducts as $lowStockProduct)
                    <li wire:key="low-stock-{{ $lowStockProduct->public_id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span class="font-semibold text-amber-950">{{ $lowStockProduct->name }}</span>
                        <span class="text-sm text-amber-900">
                            {{ $lowStockProduct->stock_quantity }} left · alert at {{ $lowStockProduct->effectiveLowStockThreshold() }}
                            <a href="{{ route('vendor.products.edit', ['vendor' => $vendor->public_id, 'product' => $lowStockProduct->public_id]) }}" class="ms-2 font-semibold text-brand-800 underline underline-offset-2">{{ __('Restock') }}</a>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($canManageVacation)
        <section class="mt-8 card p-6" aria-labelledby="vacation-title">
            <h2 id="vacation-title" class="text-lg font-semibold text-slate-950">{{ __('Vacation mode') }}</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">{{ __('Pause selling while you are away. Products disappear from the storefront and cannot be ordered, but orders already placed keep moving and your catalog stays as it is.') }}</p>

            <form wire:submit="saveVacation" class="mt-5 space-y-4">
                <label class="flex items-center gap-3 text-sm font-semibold text-slate-900">
                    <input type="checkbox" wire:model="vacation_mode" class="h-5 w-5 rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                    {{ __('Pause my store') }}
                </label>

                <div class="grid gap-4 sm:grid-cols-[1.4fr_0.6fr]">
                    <div>
                        <label for="vacation_message" class="label">{{ __('Message for shoppers (optional)') }}</label>
                        <input id="vacation_message" type="text" wire:model="vacation_message" maxlength="255"
                            placeholder="{{ __('We are on a short break and will be back soon.') }}" class="input">
                        @error('vacation_message') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="vacation_until" class="label">{{ __('Reopen on (optional)') }}</label>
                        <input id="vacation_until" type="date" wire:model="vacation_until" min="{{ today()->toDateString() }}" class="input">
                        @error('vacation_until') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button type="submit" wire:loading.attr="disabled" class="btn btn-primary">{{ __('Save vacation settings') }}</button>
            </form>
        </section>
    @endif

    <section class="mt-8 card p-6">
        <h2 class="text-lg font-semibold text-slate-950">{{ __('Marketplace tools') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Tools for running your store on Shop.') }}</p>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('vendor.products.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Products') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Add and manage the products in your catalog.') }}</p>
                <span class="mt-3 inline-flex rounded-full bg-brand-700 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->products_count }} {{ __(Str::plural('product', $vendor->products_count)) }}</span>
            </a>
            <a href="{{ route('vendor.orders.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Orders') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Confirm, ship and deliver buyer orders.') }}</p>
                <span class="mt-3 inline-flex rounded-full bg-brand-700 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->orders_count }} {{ __(Str::plural('order', $vendor->orders_count)) }}</span>
            </a>
            <a href="{{ route('vendor.reviews.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Reviews') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('What buyers said after receiving your products.') }}</p>
            </a>
            <a href="{{ route('vendor.team.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Team settings') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Invite teammates and manage their roles and access.') }}</p>
                <span class="mt-3 inline-flex rounded-full bg-brand-700 px-2 py-1 text-[11px] font-semibold text-white">{{ $vendor->active_members_count }} active</span>
            </a>
            <a href="{{ route('vendor.reports.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Sales reports') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Revenue, orders and top products by day, week or month, with CSV exports.') }}</p>
            </a>
            <a href="{{ route('vendor.shipping.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Shipping & stock alerts') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Delivery zones by governorate and city, free-over thresholds and low-stock levels.') }}</p>
                @if ($lowStockProducts->isNotEmpty())
                    <span class="mt-3 inline-flex rounded-full bg-amber-400 px-2 py-1 text-[11px] font-semibold text-slate-950">{{ $lowStockProducts->count() }} low stock</span>
                @endif
            </a>
            <a href="{{ route('vendor.inventory.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Inventory') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Stock levels, adjustments with a reason, and the full movement history.') }}</p>
            </a>
            <a href="{{ route('vendor.payouts.index', ['vendor' => $vendor->public_id]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Payouts') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Your balance from delivered orders, commission and payout requests.') }}</p>
            </a>
            <a href="{{ route('store.show', ['slug' => $vendor->slug]) }}" class="rounded-2xl border border-brand-200 bg-brand-50 p-4 transition hover:border-brand-300">
                <p class="font-semibold text-slate-800">{{ __('Public storefront') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('See your store the way shoppers see it.') }}</p>
            </a>
        </div>
    </section>
</div>
