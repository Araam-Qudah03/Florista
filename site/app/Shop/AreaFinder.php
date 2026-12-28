<?php

namespace App\Shop;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Finds a town or area in Jordan by its name (Google Places API), so the owner adds a delivery area without coordinates.
 */
class AreaFinder
{
    private const URL = 'https://places.googleapis.com/v1/places:searchText';

    /**
     * @return array{lat: float, lng: float, radius_km: float}|null
     */
    public function find(string $name): ?array
    {
        $key = config('services.google_maps.server_key');

        if (blank($key) || blank(trim($name))) {
            return null;
        }

        try {
            $response = Http::timeout(6)
                ->withHeaders(['X-Goog-Api-Key' => (string) $key, 'X-Goog-FieldMask' => 'places.location,places.viewport'])
                ->post(self::URL, ['textQuery' => trim($name).'، الأردن', 'regionCode' => 'JO', 'languageCode' => 'ar', 'pageSize' => 1]);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->failed()) {
            Log::warning('Google Places: refused', ['status' => $response->status(), 'reason' => $response->json('error.status')]);

            return null;
        }

        $place = $response->json('places.0');

        if (! isset($place['location']['latitude'], $place['location']['longitude'])) {
            return null;
        }

        $lat = (float) $place['location']['latitude'];
        $lng = (float) $place['location']['longitude'];

        // The circle reaches the farther corner of the box Google draws around the area
        $reach = collect(['low', 'high'])
            ->filter(fn (string $corner): bool => isset($place['viewport'][$corner]['latitude'], $place['viewport'][$corner]['longitude']))
            ->map(fn (string $corner): float => DeliveryPricing::straightKm($lat, $lng, (float) $place['viewport'][$corner]['latitude'], (float) $place['viewport'][$corner]['longitude']))
            ->max() ?? 3;

        return ['lat' => round($lat, 6), 'lng' => round($lng, 6), 'radius_km' => min(40, max(1, ceil($reach * 2) / 2))];
    }
}
