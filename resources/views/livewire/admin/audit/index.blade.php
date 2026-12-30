<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">Administration</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">Audit log</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 grid gap-3 sm:grid-cols-3">
        <div>
            <label for="audit-action" class="label">Action</label>
            <select id="audit-action" wire:model.live="action" class="input">
                <option value="">All actions</option>
                @foreach ($actions as $actionName)
                    <option value="{{ $actionName }}">{{ str($actionName)->replace('.', ' ')->headline() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="audit-actor" class="label">Administrator</label>
            <input id="audit-actor" type="search" wire:model.live.debounce.300ms="actor" placeholder="Name or email" class="input">
        </div>
        <div>
            <label for="audit-search" class="label">Subject</label>
            <input id="audit-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Store, product, order…" class="input">
        </div>
    </div>

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($logs as $log)
                <li wire:key="audit-{{ $log->public_id }}" class="flex flex-wrap items-start justify-between gap-3 p-5">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-950">
                            {{ $log->actionLabel() }}
                            @if ($log->subject_label)
                                <span class="font-normal text-slate-500">· {{ $log->subject_label }}</span>
                            @endif
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $log->actor?->name ?? 'System' }}{{ $log->actor ? ' ('.$log->actor->email.')' : '' }}
                            · {{ $log->created_at->format('M j, Y, g:i a') }}
                            @if ($log->ip_address) · {{ $log->ip_address }} @endif
                        </p>
                        @if (! empty($log->meta))
                            <p class="mt-1 text-xs leading-5 text-slate-400">
                                @foreach ($log->meta as $key => $value)
                                    {{ str($key)->headline() }}: {{ is_array($value) ? json_encode($value) : $value }}{{ ! $loop->last ? ' · ' : '' }}
                                @endforeach
                            </p>
                        @endif
                    </div>
                    <span class="badge badge-brand">{{ $log->action }}</span>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">No audit entries match these filters yet.</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $logs->links() }}</div>
</div>
