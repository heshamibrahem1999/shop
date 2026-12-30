<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow">{{ __('Your account') }}</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Notifications') }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ $unreadCount }} unread</p>
        </div>
        @if ($unreadCount > 0)
            <button type="button" wire:click="markAllRead" class="btn btn-secondary">{{ __('Mark all as read') }}</button>
        @endif
    </div>

    <section class="card mt-8 flex flex-wrap items-center justify-between gap-3 p-5">
        <div>
            <h2 class="font-semibold text-slate-950">{{ __('Cart reminders') }}</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $cartRemindersOptOut
                    ? __('Reminders about items left in your cart are off.')
                    : __('We remind you once if items sit in your cart for over a day.') }}
            </p>
        </div>
        <button type="button" wire:click="toggleCartReminders" class="btn btn-secondary">
            {{ $cartRemindersOptOut ? __('Turn reminders on') : __('Turn reminders off') }}
        </button>
    </section>

    @if ($notifications->isEmpty())
        <section class="empty-state mt-10">
            <h2 class="text-lg font-semibold text-slate-950">{{ __('No notifications yet') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">{{ __('Order updates and store news will land here.') }}</p>
        </section>
    @else
        <div class="mt-8 space-y-3">
            @foreach ($notifications as $notification)
                <article wire:key="notification-{{ $notification->id }}" @class([
                    'card flex flex-wrap items-start justify-between gap-3 p-5',
                    'border-brand-300 bg-brand-50/60' => $notification->read_at === null,
                ])>
                    <div class="min-w-0">
                        <h2 class="font-semibold text-slate-950">
                            @if (! empty($notification->data['url']))
                                <a href="{{ $notification->data['url'] }}" class="transition hover:text-brand-700">{{ $notification->data['title'] ?? 'Notification' }}</a>
                            @else
                                {{ $notification->data['title'] ?? 'Notification' }}
                            @endif
                            @if ($notification->read_at === null)
                                <span class="badge badge-brand ms-2">{{ __('New') }}</span>
                            @endif
                        </h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    @if ($notification->read_at === null)
                        <button type="button" wire:click="markRead('{{ $notification->id }}')" class="btn btn-secondary min-h-10 px-4 py-2">{{ __('Mark as read') }}</button>
                    @endif
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $notifications->links() }}</div>
    @endif
</div>
