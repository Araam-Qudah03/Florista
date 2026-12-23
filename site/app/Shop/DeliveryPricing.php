<?php

namespace App\Shop;

/**
 * Home-delivery fee by driving distance (source/admin-audit.md): the band's price is a flat fee for the whole band.
 * A distance on a boundary belongs to the lower band (6 km pays the 0–6 band). Past the last band delivery is blocked.
 */
class DeliveryPricing
{
    /**
     * @return list<array{from: float, to: float, fee: float}>
     */
    public function bands(): array
    {
        return array_map(fn (array $band): array => [
            'from' => (float) $band['from'],
            'to' => (float) $band['to'],
            'fee' => (float) $band['fee'],
        ], config('shop.delivery.bands'));
    }

    /**
     * The fee for a distance in km, or null when the address is outside the delivery area.
     */
    public function feeFor(float $km): ?float
    {
        if ($km < 0) {
            return null;
        }

        foreach ($this->bands() as $band) {
            if (($km > $band['from'] || ($band['from'] == 0.0 && $km >= 0)) && $km <= $band['to']) {
                return $band['fee'];
            }
        }

        return null;
    }

    public function isDeliverable(float $km): bool
    {
        return $this->feeFor($km) !== null;
    }

    public function maxDistance(): float
    {
        return max(array_column($this->bands(), 'to'));
    }

    public function lowestFee(): float
    {
        return min(array_column($this->bands(), 'fee'));
    }
}
