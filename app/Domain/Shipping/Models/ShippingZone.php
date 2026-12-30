<?php

namespace App\Domain\Shipping\Models;

use App\Domain\Sellers\Models\Vendor;
use App\Support\Models\HasPublicId;
use App\Support\Money\MoneyFormatter;
use Database\Factories\ShippingZoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $fee_minor
 * @property int|null $free_over_minor
 * @property bool $is_active
 */
#[Fillable([
    'vendor_id',
    'name',
    'state',
    'city',
    'currency',
    'fee_minor',
    'free_over_minor',
    'is_active',
])]
class ShippingZone extends Model
{
    /** @use HasFactory<ShippingZoneFactory> */
    use HasFactory, HasPublicId;

    protected static function newFactory(): ShippingZoneFactory
    {
        return ShippingZoneFactory::new();
    }

    protected function casts(): array
    {
        return [
            'fee_minor' => 'integer',
            'free_over_minor' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function formattedFee(): string
    {
        return MoneyFormatter::formatMinor($this->fee_minor, $this->currency);
    }

    public function formattedFreeOver(): ?string
    {
        return $this->free_over_minor === null
            ? null
            : MoneyFormatter::formatMinor($this->free_over_minor, $this->currency);
    }

    public function areaLabel(): string
    {
        $parts = array_filter([$this->city, $this->state]);

        return $parts === [] ? 'Everywhere else' : implode(', ', $parts);
    }
}
