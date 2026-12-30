<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class AbandonedCartNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string>  $productNames
     */
    public function __construct(
        private readonly array $productNames,
        private readonly int $itemCount,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('You left something in your cart'))
            ->line(__('Your cart still has :count item(s) waiting: :names.', [
                'count' => $this->itemCount,
                'names' => implode(', ', $this->productNames),
            ]))
            ->action(__('Return to your cart'), route('cart.index'))
            ->line(__('You can turn these reminders off from your notifications page.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('You left something in your cart'),
            'message' => __('Your cart still has :count item(s) waiting: :names.', [
                'count' => $this->itemCount,
                'names' => implode(', ', $this->productNames),
            ]),
            'url' => route('cart.index'),
            'item_count' => $this->itemCount,
        ];
    }
}
