<?php

namespace App\Application\Shipping;

use App\Domain\Shipping\Models\ShippingZone;

/**
 * Prices delivery for one store order from the store's shipping zones.
 *
 * A zone matches when its governorate (address state) and city, where
 * set, equal the delivery address text ignoring case and surrounding
 * spaces. The most specific match wins: city + governorate, then
 * governorate, then city, then the catch-all zone with neither set.
 * Stores without a matching zone ship free, as before zones existed.
 */
final class ShippingService
{
    /**
     * @return array{fee_minor: int, zone: ShippingZone|null, free: bool}
     */
    public function quote(
        int $vendorId,
        string $currency,
        ?string $state,
        ?string $city,
        int $subtotalMinor,
    ): array {
        $zones = ShippingZone::query()
            ->where('vendor_id', $vendorId)
            ->where('currency', $currency)
            ->where('is_active', true)
            ->get();

        $state = $this->normalize($state);
        $city = $this->normalize($city);

        $best = null;
        $bestScore = -1;

        foreach ($zones as $zone) {
            $zoneState = $this->normalize($zone->state);
            $zoneCity = $this->normalize($zone->city);

            if ($zoneState !== null && $zoneState !== $state) {
                continue;
            }

            if ($zoneCity !== null && $zoneCity !== $city) {
                continue;
            }

            $score = ($zoneState !== null ? 1 : 0) + ($zoneCity !== null ? 2 : 0);

            if ($score > $bestScore) {
                $best = $zone;
                $bestScore = $score;
            }
        }

        if ($best === null) {
            return ['fee_minor' => 0, 'zone' => null, 'free' => true];
        }

        $free = $best->fee_minor === 0
            || ($best->free_over_minor !== null && $subtotalMinor >= $best->free_over_minor);

        return [
            'fee_minor' => $free ? 0 : $best->fee_minor,
            'zone' => $best,
            'free' => $free,
        ];
    }

    private function normalize(?string $value): ?string
    {
        $value = mb_strtolower(trim((string) $value));

        return $value === '' ? null : $value;
    }
}
