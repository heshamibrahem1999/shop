<?php

namespace App\Notifications;

use App\Domain\Ordering\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class NewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $orderId,
        private readonly string $reference,
        private readonly string $vendorName,
        private readonly string $vendorPublicId,
        private readonly string $orderPublicId,
        private readonly string $total,
        private readonly string $buyerName,
    ) {}

    public static function forOrder(Order $order): self
    {
        return new self(
            $order->getKey(),
            $order->reference(),
            $order->vendor->name,
            $order->vendor->public_id,
            $order->public_id,
            $order->formattedTotal(),
            $order->user->name,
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
            ->subject("New order {$this->reference} for {$this->vendorName}")
            ->line("{$this->buyerName} placed order {$this->reference} totalling {$this->total}, payable on delivery.")
            ->action('Open the order', $this->url());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => "New order {$this->reference}",
            'message' => "{$this->buyerName} ordered {$this->total} from {$this->vendorName}.",
            'url' => $this->url(),
            'order_id' => $this->orderId,
            'order_reference' => $this->reference,
            'status' => 'pending',
        ];
    }

    private function url(): string
    {
        return route('vendor.orders.show', [
            'vendor' => $this->vendorPublicId,
            'order' => $this->orderPublicId,
        ]);
    }
}
