<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-orange-600">Seller workspace</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">My stores</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                Manage your seller accounts from one place. Each store has its own team and permissions.
            </p>
        </div>

        <a
            href="{{ route('vendor.create') }}"
            class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600"
        >
            Create a store
        </a>
    </div>

    @if ($this->vendors->isEmpty())
        <section class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-50 text-2xl text-orange-600">
                +
            </div>
            <h2 class="mt-5 text-lg font-semibold text-slate-950">You don't have a store yet</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                Create your seller profile to start setting up your store. Your application will be reviewed by the Shop team.
            </p>
            <a
                href="{{ route('vendor.create') }}"
                class="mt-6 inline-flex rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800"
            >
                Create your first store
            </a>
        </section>
    @else
        <div class="mt-8 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->vendors as $vendor)
                <article wire:key="vendor-{{ $vendor->public_id }}" class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-lg font-bold text-slate-700">
                            {{ mb_strtoupper(mb_substr($vendor->name, 0, 1)) }}
                        </div>

                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700' => $vendor->status->value === 'active',
                            'bg-amber-50 text-amber-700' => $vendor->status->value === 'pending',
                            'bg-red-50 text-red-700' => in_array($vendor->status->value, ['suspended', 'rejected'], true),
                        ])>
                            {{ str($vendor->status->value)->headline() }}
                        </span>
                    </div>

                    <h2 class="mt-5 text-lg font-semibold text-slate-950">{{ $vendor->name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">shop/{{ $vendor->slug }}</p>

                    <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-sm">
                        <span class="text-slate-500">Active team members</span>
                        <span class="font-semibold text-slate-900">{{ $vendor->active_members_count }}</span>
                    </div>

                    <a
                        href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}"
                        class="mt-5 inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                    >
                        Open store dashboard
                    </a>
                </article>
            @endforeach
        </div>
    @endif
</div>
