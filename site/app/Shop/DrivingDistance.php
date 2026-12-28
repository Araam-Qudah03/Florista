<?php

namespace App\Shop;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The driving distance from the shop to a customer's pin (Google Routes API). The site asks Google itself: a distance
 * sent by the browser could be changed to pay a smaller delivery fee.
 */
class DrivingDistance
{
    private const URL = 'https://routes.googleapis.com/directions/v2:computeRoutes';

    /** The map is used only when it can also be priced. */
    public static function isOn(): bool
    {
        return filled(config('services.google_maps.browser_key')) && filled(config('services.google_maps.server_key'));
    }

    /**
     * Kilometres by road, or null when Google has no route or did not answer. There is no straight-line fallback: it
     * would be shorter than the road and charge the wrong fee.
     */
    public function kmTo(float $lat, float $lng): ?float
    {
        $from = config('shop.delivery.origin');
        $key = 'driving-km:'.md5(implode(',', [$from['lat'], $from['lng'], round($lat, 4), round($lng, 4)]));

        if (($known = Cache::get($key)) !== null) {
            return (float) $known;
        }

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'X-Goog-Api-Key' => (string) config('services.google_maps.server_key'),
                    'X-Goog-FieldMask' => 'routes.distanceMeters',
                ])
                ->post(self::URL, [
                    'origin' => $this->point((float) $from['lat'], (float) $from['lng']),
                    'destination' => $this->point($lat, $lng),
                    'travelMode' => 'DRIVE',
                ]);
        } catch (ConnectionException) {
            Log::warning('Google Routes: no connection');

            return null;
        }

        if ($response->failed()) {
            Log::warning('Google Routes: refused', ['status' => $response->status(), 'reason' => $response->json('error.status')]);

            return null;
        }

        // Google leaves the distance out of a route of zero metres
        $meters = $response->json('routes.0') === null ? null : (int) $response->json('routes.0.distanceMeters', 0);

        if ($meters === null) {
            return null;
        }

        $km = round($meters / 1000, 2);
        Cache::put($key, $km, now()->addHour());

        return $km;
    }

    /**
     * @return array{location: array{latLng: array{latitude: float, longitude: float}}}
     */
    private function point(float $lat, float $lng): array
    {
        return ['location' => ['latLng' => ['latitude' => $lat, 'longitude' => $lng]]];
    }
}
