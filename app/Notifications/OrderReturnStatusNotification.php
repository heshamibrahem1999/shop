<?php

namespace App\Notifications;

use App\Domain\Returns\Models\OrderReturn;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class OrderReturnStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $reference,
        private readonly string $statusLabel,
        private readonly string $orderPublicId,
        private readonly string $refundAmount,
    ) {}

    public static function forReturn(OrderReturn $return): self
    {
        return new self(
            $return->reference(),
            $return->status->label(),
            $return->order->public_id,
            $return->formattedRefundAmount(),
        );
    }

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
            ->subject("Return {$this->reference}: {$this->statusLabel}")
            ->line("Your return {$this->reference} ({$this->refundAmount}) is now: {$this->statusLabel}.")
            ->action('View your order', route('orders.show', ['order' => $this->orderPublicId]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => "Return {$this->reference} updated",
            'message' => "Your return of {$this->refundAmount} is now: {$this->statusLabel}.",
            'url' => route('orders.show', ['order' => $this->orderPublicId]),
            'return_reference' => $this->reference,
        ];
    }
}
