<?php

namespace App\Http\Resources\Api\V1;

use App\Domain\Ordering\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'reference' => $this->reference(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_method' => $this->payment_method->value,
            'payment_status' => $this->payment_status,
            'currency' => $this->currency,
            'subtotal_minor' => $this->subtotal_minor,
            'discount_minor' => (int) $this->discount_minor,
            'coupon_code' => $this->coupon_code,
            'loyalty_discount_minor' => (int) $this->loyalty_discount_minor,
            'loyalty_points' => (int) $this->loyalty_points,
            'gift_card_discount_minor' => (int) $this->gift_card_discount_minor,
            'gift_card_code' => $this->gift_card_code,
            'shipping_minor' => $this->shipping_minor,
            'shipping_zone_name' => $this->shipping_zone_name,
            'total_minor' => $this->total_minor,
            'formatted_total' => $this->formattedTotal(),
            'store' => new StoreResource($this->whenLoaded('vendor')),
            'delivery' => [
                'recipient_name' => $this->recipient_name,
                'phone' => $this->phone,
                'country_code' => $this->country_code,
                'state' => $this->state,
                'city' => $this->city,
                'postal_code' => $this->postal_code,
                'address_line_1' => $this->address_line_1,
                'address_line_2' => $this->address_line_2,
            ],
            'notes' => $this->notes,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item): array => [
                'product_id' => $item->product?->public_id,
                'name' => $item->product_name,
                'sku' => $item->product_sku,
                'variant_label' => $item->variant_label,
                'quantity' => $item->quantity,
                'unit_price_minor' => $item->unit_price_minor,
                'line_total_minor' => $item->line_total_minor,
            ])->all()),
            'placed_at' => $this->created_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
