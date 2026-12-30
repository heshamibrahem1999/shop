<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('vendor.dashboard', ['vendor' => $vendor->public_id]) }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">{{ __('← :name dashboard', ['name' => $vendor->name]) }}</a>

    <h1 class="mt-6 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Store team') }}</h1>
    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
        {{ __('Owners and admins run the store. Catalog managers handle products, inventory managers handle stock, and fulfillment staff handle orders. Suspended members keep their role but cannot open the workspace.') }}
    </p>

    @error('team')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    @if ($canManage)
        <section class="mt-8 card p-6">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('Invite a team member') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Existing accounts join immediately. New emails get a registration link and join when they sign up with that address.') }}</p>
            <form wire:submit="invite" class="mt-5 flex flex-col gap-3 sm:flex-row">
                <div class="flex-1">
                    <label for="invite_email" class="sr-only">{{ __('Email address') }}</label>
                    <input id="invite_email" type="email" wire:model="invite_email" required placeholder="teammate@example.com"
                        class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    @error('invite_email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="invite_role" class="sr-only">{{ __('Role') }}</label>
                    <select id="invite_role" wire:model="invite_role"
                        class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                        @foreach ($roleOptions as $roleValue => $roleLabel)
                            @if ($roleValue !== 'vendor_owner' || $actorIsOwner)
                                <option value="{{ $roleValue }}">{{ $roleLabel }}</option>
                            @endif
                        @endforeach
                    </select>
                    @error('invite_role') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled"
                    class="shrink-0 rounded-full bg-brand-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-wait disabled:opacity-60">
                    {{ __('Send invite') }}
                </button>
            </form>
        </section>
    @endif

    <section class="mt-8 overflow-hidden card">
        <div class="border-b border-slate-100 p-5">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('Members') }}</h2>
        </div>
        <ul class="divide-y divide-slate-100">
            @foreach ($memberships as $membership)
                @php($memberRole = $roles[$membership->getKey()] ?? null)
                <li wire:key="team-member-{{ $membership->getKey() }}" class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-800">
                            {{ mb_strtoupper(mb_substr($membership->user->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="truncate font-semibold text-slate-950">{{ $membership->user->name }}</span>
                                @if ($membership->user_id === $actor->getKey())
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ __('You') }}</span>
                                @endif
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-700' => $membership->status->value === 'active',
                                    'bg-red-50 text-red-700' => $membership->status->value === 'suspended',
                                    'bg-amber-50 text-amber-700' => $membership->status->value === 'invited',
                                ])>{{ str($membership->status->value)->headline() }}</span>
                            </p>
                            <p class="truncate text-sm text-slate-500">
                                {{ $membership->user->email }} · {{ \App\Application\Sellers\VendorTeamService::roleLabel($memberRole) }}
                                @if ($membership->joined_at) · joined {{ $membership->joined_at->translatedFormat('M j, Y') }}@endif
                            </p>
                        </div>
                    </div>

                    @if ($canManage && $membership->user_id !== $actor->getKey() && ($memberRole !== 'vendor_owner' || $actorIsOwner))
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="sr-only" for="role-{{ $membership->getKey() }}">Role for {{ $membership->user->name }}</label>
                            <select id="role-{{ $membership->getKey() }}"
                                wire:change="changeRole({{ $membership->getKey() }}, $event.target.value)"
                                class="rounded-2xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                                @foreach ($roleOptions as $roleValue => $roleLabel)
                                    @if ($roleValue !== 'vendor_owner' || $actorIsOwner)
                                        <option value="{{ $roleValue }}" @selected($memberRole === $roleValue)>{{ $roleLabel }}</option>
                                    @endif
                                @endforeach
                            </select>
                            @if ($membership->status->value === 'active')
                                <button type="button" wire:click="suspend({{ $membership->getKey() }})" wire:confirm="{{ __('Suspend :name? They will lose workspace access until reactivated.', ['name' => $membership->user->name]) }}"
                                    class="rounded-2xl border border-amber-300 px-4 py-2.5 text-sm font-semibold text-amber-800 transition hover:bg-amber-50">{{ __('Suspend') }}</button>
                            @elseif ($membership->status->value === 'suspended')
                                <button type="button" wire:click="reactivate({{ $membership->getKey() }})"
                                    class="rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Reactivate') }}</button>
                            @endif
                            <button type="button" wire:click="remove({{ $membership->getKey() }})" wire:confirm="{{ __('Remove :name from the team? Their access ends immediately.', ['name' => $membership->user->name]) }}"
                                class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Remove') }}</button>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    @if ($canManage && $invitations->isNotEmpty())
        <section class="mt-8 overflow-hidden card">
            <div class="border-b border-slate-100 p-5">
                <h2 class="text-lg font-semibold text-slate-950">{{ __('Pending invitations') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('These people join automatically when they register with the invited email.') }}</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($invitations as $invitation)
                    <li wire:key="team-invitation-{{ $invitation->getKey() }}" class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-slate-950">{{ $invitation->email }}</p>
                            <p class="text-sm text-slate-500">
                                {{ \App\Application\Sellers\VendorTeamService::roleLabel($invitation->role) }} ·
                                expires {{ $invitation->expires_at->translatedFormat('M j, Y') }}
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="resendInvitation('{{ $invitation->public_id }}')"
                                class="rounded-2xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('Resend') }}</button>
                            <button type="button" wire:click="cancelInvitation('{{ $invitation->public_id }}')" wire:confirm="{{ __('Cancel the invitation for :email?', ['email' => $invitation->email]) }}"
                                class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Cancel') }}</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-8 rounded-2xl border border-red-100 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-950">{{ __('Leave this team') }}</h2>
        <p class="mt-1 text-sm text-slate-500">You will lose access to the {{ $vendor->name }} workspace immediately. The last owner must make someone else an owner before leaving.</p>
        <button type="button" wire:click="leave" wire:confirm="{{ __('Leave the :name team?', ['name' => $vendor->name]) }}"
            class="mt-4 rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">
            {{ __('Leave team') }}
        </button>
    </section>
</div>
