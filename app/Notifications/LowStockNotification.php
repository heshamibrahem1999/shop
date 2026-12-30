<?php

namespace App\Notifications;

use App\Domain\Catalog\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $productName,
        private readonly string $vendorName,
        private readonly string $vendorPublicId,
        private readonly int $stockQuantity,
        private readonly int $threshold,
    ) {}

    public static function forProduct(Product $product, int $threshold): self
    {
        return new self(
            $product->name,
            $product->vendor->name,
            $product->vendor->public_id,
            $product->stock_quantity,
            $threshold,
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
            ->subject("Low stock: {$this->productName} at {$this->vendorName}")
            ->line("{$this->productName} is down to {$this->stockQuantity} in stock, at or below your alert level of {$this->threshold}.")
            ->action('Open store dashboard', $this->url());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => "Low stock: {$this->productName}",
            'message' => "{$this->productName} is down to {$this->stockQuantity} in stock (alert level {$this->threshold}).",
            'url' => $this->url(),
            'product_name' => $this->productName,
            'stock_quantity' => $this->stockQuantity,
            'threshold' => $this->threshold,
        ];
    }

    private function url(): string
    {
        return route('vendor.dashboard', ['vendor' => $this->vendorPublicId]);
    }
}
