<?php

namespace App\Http\Resources\Api\V1;

use App\Domain\Sellers\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Vendor */
class StoreResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'default_currency' => $this->default_currency,
            'is_on_vacation' => $this->isOnVacation(),
            'vacation_message' => $this->isOnVacation() ? $this->vacation_message : null,
            'vacation_until' => $this->isOnVacation() ? $this->vacation_until?->toDateString() : null,
            'products_count' => $this->whenCounted('products'),
            'url' => route('store.show', ['slug' => $this->slug]),
        ];
    }
}
