<?php

namespace App\Notifications;

use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class OrderStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $orderId,
        private readonly string $reference,
        private readonly string $vendorName,
        private readonly OrderStatus $status,
        private readonly string $orderPublicId,
    ) {}

    public static function forOrder(Order $order): self
    {
        return new self(
            $order->getKey(),
            $order->reference(),
            $order->vendor->name,
            $order->status,
            $order->public_id,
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
            ->subject("Order {$this->reference} is now {$this->status->label()}")
            ->line("Your order {$this->reference} from {$this->vendorName} is now {$this->status->label()}.")
            ->action('View your order', route('orders.show', ['order' => $this->orderPublicId]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => "Order {$this->reference} {$this->status->label()}",
            'message' => "Your order from {$this->vendorName} is now {$this->status->label()}.",
            'url' => route('orders.show', ['order' => $this->orderPublicId]),
            'order_id' => $this->orderId,
            'order_reference' => $this->reference,
            'status' => $this->status->value,
        ];
    }
}
