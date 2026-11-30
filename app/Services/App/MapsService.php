<?php

declare(strict_types=1);

namespace App\Services\App;

use App\Services\App\Concerns\FindsPlaces;
use App\Support\Typed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Server-side proxy for Google Maps Platform so the mobile app never holds the API key. The key is IP-restricted to
 * this server, so all Places / Geocoding / Static Maps traffic must originate here. Results are cached to keep cost and
 * latency down (autocomplete is keystroke-heavy).
 */
class MapsService
{
    use FindsPlaces;

    private const string PLACES_BASE = 'https://places.googleapis.com/v1';

    private const string MAPS_BASE = 'https://maps.googleapis.com/maps/api';

    public function enabled(): bool
    {
        return $this->key() !== '';
    }

    /**
     * Forward-geocode a free-text address to coordinates (for centering a map
     * on an address the user typed/stored without a placeId).
     *
     * @return array{address: string, lat: mixed, lng: mixed}|null
     */
    public function geocode(string $address): ?array
    {
        $address = trim($address);
        if ($address === '' || ! $this->enabled()) {
            return null;
        }

        return Cache::remember('maps:geo:'.md5(Str::lower($address)), now()->addDays(30), function () use ($address): ?array {
            $res = Http::get(self::MAPS_BASE.'/geocode/json', [
                'address' => $address,
                'key' => $this->key(),
            ]);

            $first = $res->json('results.0');
            if (! is_array($first)) {
                return null;
            }

            return [
                'address' => Typed::string(data_get($first, 'formatted_address'), $address),
                'lat' => data_get($first, 'geometry.location.lat'),
                'lng' => data_get($first, 'geometry.location.lng'),
            ];
        });
    }

    /**
     * A signed-by-key Static Maps image URL for a lat/lng. The app embeds this directly in an Image widget; the key
     * never reaches the client because the URL is generated here and the image bytes are streamed via the proxy
     * endpoint (see MapsController::staticMap).
     */
    public function staticMapUrl(float $lat, float $lng, int $zoom = 15, int $width = 640, int $height = 320, int $scale = 2): string
    {
        $marker = "color:0x14B8A6|{$lat},{$lng}";

        return self::MAPS_BASE.'/staticmap?'.http_build_query([
            'center' => "{$lat},{$lng}",
            'zoom' => $zoom,
            'size' => "{$width}x{$height}",
            'scale' => $scale,
            'markers' => $marker,
            'key' => $this->key(),
        ]);
    }

    /**
     * A static map for live tracking: the contractor's position (teal pin
     * labeled P) + the destination (dark pin labeled D) + a straight path
     * between them, auto-fit so both are visible. Drives the Uber-style view.
     */
    public function routeMapUrl(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng,
        int $width = 640,
        int $height = 360,
        int $scale = 2,
    ): string {
        $params = [
            'size' => "{$width}x{$height}",
            'scale' => $scale,
            'key' => $this->key(),
        ];

        // The real driving route first: the Directions API's encoded polyline goes straight to Static Maps via
        // `path=enc:`. Without Directions a straight line stands in, so the map never breaks.
        $poly = $this->drivingPolyline($fromLat, $fromLng, $toLat, $toLng);
        $path = $poly !== null
            ? "color:0x14B8A6CC|weight:5|enc:{$poly}"
            : "color:0x14B8A6AA|weight:4|{$fromLat},{$fromLng}|{$toLat},{$toLng}";

        // http_build_query can't repeat keys, so build markers/path manually.
        $extra = implode('&', [
            'markers='.rawurlencode("color:0x14B8A6|label:P|{$fromLat},{$fromLng}"),
            'markers='.rawurlencode("color:0x0A0A0B|label:D|{$toLat},{$toLng}"),
            'path='.rawurlencode($path),
        ]);

        return self::MAPS_BASE.'/staticmap?'.http_build_query($params).'&'.$extra;
    }

    /**
     * The full driving route between two points (Directions API), cached briefly. Returns the encoded overview polyline
     * (for the app to decode and draw on an interactive Google Map, Uber-style) plus the route distance and duration.
     * More in docs/internal/audit/MapsService.md.
     *
     * @return array{polyline: ?string, distance_meters: ?int, duration_seconds: ?int, steps: list<array{instruction: string, maneuver: mixed, distance_meters: int, lat: ?float, lng: ?float}>}
     */
    public function directions(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng,
    ): array {
        $empty = ['polyline' => null, 'distance_meters' => null, 'duration_seconds' => null, 'steps' => []];
        if (! $this->enabled()) {
            return $empty;
        }

        // Round coords so small GPS jitter still hits the cache.
        $ck = 'maps:dir:'.md5(
            round($fromLat, 3).','.round($fromLng, 3).'|'
            .round($toLat, 4).','.round($toLng, 4)
        );

        return Cache::remember($ck, now()->addMinutes(2), function () use ($fromLat, $fromLng, $toLat, $toLng, $empty): array {
            try {
                $route = Http::timeout(6)->get(self::MAPS_BASE.'/directions/json', [
                    'origin' => "{$fromLat},{$fromLng}",
                    'destination' => "{$toLat},{$toLng}",
                    'mode' => 'driving',
                    'key' => $this->key(),
                ])->json('routes.0');
                $poly = data_get($route, 'overview_polyline.points');
                $leg = data_get($route, 'legs.0');
                $steps = data_get($leg, 'steps');

                return [
                    'polyline' => is_string($poly) && $poly !== '' ? $poly : null,
                    'distance_meters' => is_numeric($meters = data_get($leg, 'distance.value')) ? Typed::int($meters) : null,
                    'duration_seconds' => is_numeric($seconds = data_get($leg, 'duration.value')) ? Typed::int($seconds) : null,
                    'steps' => is_array($steps) ? array_values(array_map($this->step(...), $steps)) : [],
                ];
            } catch (Throwable) {
                return $empty;
            }
        });
    }

    /**
     * One turn of the in-app guidance ("In 200 m, turn right onto Av. ..."), with where it ends so the app can advance
     * off the contractor's live GPS. The HTML becomes plain text: a space goes before each tag so adjacent words do not
     * fuse ("on<b>Main</b>" reads "on Main"), and the runs of whitespace that leaves collapse.
     *
     * @return array{instruction: string, maneuver: mixed, distance_meters: int, lat: ?float, lng: ?float}
     */
    private function step(mixed $step): array
    {
        $html = str_replace('<', ' <', Typed::string(data_get($step, 'html_instructions')));
        $lat = data_get($step, 'end_location.lat');
        $lng = data_get($step, 'end_location.lng');

        return [
            'instruction' => trim(Typed::string(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)))),
            'maneuver' => data_get($step, 'maneuver'),
            'distance_meters' => Typed::int(data_get($step, 'distance.value')),
            'lat' => $lat !== null ? Typed::float($lat) : null,
            'lng' => $lng !== null ? Typed::float($lng) : null,
        ];
    }

    private function key(): string
    {
        return Typed::string(config('services.google.maps_api_key'));
    }

    /**
     * The encoded polyline of the driving route between two points (Directions
     * API), cached briefly. Null when no route is found or the API errors.
     */
    private function drivingPolyline(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng,
    ): ?string {
        return $this->directions($fromLat, $fromLng, $toLat, $toLng)['polyline'];
    }
}
