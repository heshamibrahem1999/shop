<?php

namespace App\Notifications;

use App\Domain\Catalog\Models\Product;
use App\Support\Money\MoneyFormatter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PriceDropNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $productName,
        private readonly string $vendorSlug,
        private readonly string $productSlug,
        private readonly string $oldPrice,
        private readonly string $newPrice,
    ) {}

    public static function forProduct(Product $product, int $oldPriceMinor): self
    {
        return new self(
            $product->name,
            $product->vendor->slug,
            $product->slug,
            MoneyFormatter::formatMinor($oldPriceMinor, $product->currency),
            $product->formattedEffectivePrice(),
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
            ->subject(__('Price drop: :name', ['name' => $this->productName]))
            ->line(__(':name from your saved items dropped from :old to :new.', [
                'name' => $this->productName,
                'old' => $this->oldPrice,
                'new' => $this->newPrice,
            ]))
            ->action(__('View product'), $this->url());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('Price drop: :name', ['name' => $this->productName]),
            'message' => __(':name from your saved items dropped from :old to :new.', [
                'name' => $this->productName,
                'old' => $this->oldPrice,
                'new' => $this->newPrice,
            ]),
            'url' => $this->url(),
            'product_name' => $this->productName,
        ];
    }

    private function url(): string
    {
        return route('products.show', [
            'vendorSlug' => $this->vendorSlug,
            'productSlug' => $this->productSlug,
        ]);
    }
}
