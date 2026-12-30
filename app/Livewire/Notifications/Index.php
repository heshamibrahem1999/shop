<?php

namespace App\Livewire\Notifications;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Notifications')]
final class Index extends Component
{
    use WithPagination;

    public function markRead(string $notificationId): void
    {
        $notification = $this->user()->notifications()
            ->where('id', $notificationId)
            ->first();

        $notification?->markAsRead();
    }

    public function toggleCartReminders(): void
    {
        $user = $this->user();
        $user->forceFill([
            'cart_reminders_opt_out' => ! $user->cart_reminders_opt_out,
        ])->save();

        session()->flash('status', $user->cart_reminders_opt_out
            ? __('Cart reminders are off.')
            : __('Cart reminders are on.'));
    }

    public function markAllRead(): void
    {
        $this->user()->unreadNotifications->markAsRead();
    }

    public function render(): View
    {
        $user = $this->user();

        return view('livewire.notifications.index', [
            'notifications' => $user->notifications()->latest()->paginate(20),
            'unreadCount' => $user->unreadNotifications()->count(),
            'cartRemindersOptOut' => (bool) $user->cart_reminders_opt_out,
        ]);
    }

    private function user(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
