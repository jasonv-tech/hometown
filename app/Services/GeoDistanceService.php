<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\UsLocation;
use App\Support\Typed;
use Illuminate\Support\Facades\Http;

class GeoDistanceService
{
    public function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        // km
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2 +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Coordinates for a ZIP: from us_locations (29,738 ZIPs, no key and no network), else from a cached Google answer,
     * else from Google. A miss is not cached. The key once read a config name that did not exist, so no company had
     * coordinates.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function getCoordinatesCached(string $zipcode): ?array
    {
        $local = UsLocation::query()->where('zipcode', $zipcode)->whereNotNull('latitude')->first();
        if ($local !== null) {
            return ['lat' => (float) $local->latitude, 'lng' => (float) $local->longitude];
        }

        $cached = self::point(cache()->get("geo_zip:{$zipcode}"));
        if ($cached !== null) {
            return $cached;
        }

        $coords = $this->fromGoogle($zipcode);
        if ($coords !== null) {
            cache()->put("geo_zip:{$zipcode}", $coords, now()->addDays(30));
        }

        return $coords;
    }

    /** @return array{lat: float, lng: float}|null */
    private function fromGoogle(string $zipcode): ?array
    {
        $key = Typed::filled(config('services.google.maps_api_key'));
        if ($key === null) {
            return null;
        }

        $answer = Http::timeout(3)->get('https://maps.googleapis.com/maps/api/geocode/json', ['address' => $zipcode, 'key' => $key])->json();

        return self::point(data_get($answer, 'results.0.geometry.location'));
    }

    /** @return array{lat: float, lng: float}|null */
    private static function point(mixed $value): ?array
    {
        $lat = data_get($value, 'lat');
        $lng = data_get($value, 'lng');

        return is_numeric($lat) && is_numeric($lng) ? ['lat' => (float) $lat, 'lng' => (float) $lng] : null;
    }
}
