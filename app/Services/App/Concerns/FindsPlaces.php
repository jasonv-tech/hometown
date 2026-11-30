<?php

declare(strict_types=1);

namespace App\Services\App\Concerns;

use App\Support\Typed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Places: what an address being typed could be, a place and its details, and businesses near a point. */
trait FindsPlaces
{
    /**
     * Address / place autocomplete (Places API New). Returns a lightweight list of { placeId, primary, secondary, full
     * } so the app can render matches as the user types. A sessionToken groups keystrokes into one billable session
     * (cheaper) and ties the later place-details lookup to it.
     *
     * @return list<array{placeId: string, primary: string, secondary: string, full: string}>
     */
    public function autocomplete(string $input, ?string $sessionToken = null, ?string $country = null): array
    {
        $input = trim($input);
        if (Str::length($input) < 2 || ! $this->enabled()) {
            return [];
        }

        $cacheKey = 'maps:ac:'.md5(Str::lower($input).'|'.($country ?? ''));

        return Cache::remember($cacheKey, now()->addHours(6), function () use ($input, $sessionToken, $country): array {
            $body = ['input' => $input];
            if ($sessionToken !== null && $sessionToken !== '') {
                $body['sessionToken'] = $sessionToken;
            }

            if ($country !== null && $country !== '') {
                $body['includedRegionCodes'] = [Str::lower($country)];
            }

            $res = Http::withHeaders([
                'X-Goog-Api-Key' => $this->key(),
                'X-Goog-FieldMask' => 'suggestions.placePrediction.placeId,'
                    .'suggestions.placePrediction.text,'
                    .'suggestions.placePrediction.structuredFormat',
            ])->post(self::PLACES_BASE.'/places:autocomplete', $body);

            if (! $res->successful()) {
                return [];
            }

            return array_values($res->collect('suggestions')
                ->map(static fn (mixed $suggestion): mixed => data_get($suggestion, 'placePrediction'))
                ->filter(static fn (mixed $place): bool => is_array($place))
                ->map(static fn (mixed $place): array => [
                    'placeId' => Typed::string(data_get($place, 'placeId')),
                    'primary' => Typed::string(data_get($place, 'structuredFormat.mainText.text', data_get($place, 'text.text'))),
                    'secondary' => Typed::string(data_get($place, 'structuredFormat.secondaryText.text')),
                    'full' => Typed::string(data_get($place, 'text.text')),
                ])
                ->all());
        });
    }

    /**
     * Resolve a placeId to its formatted address + coordinates (Places API New),
     * so a tapped suggestion fills the address field AND drops a map pin.
     *
     * @return array<string, mixed>|null
     */
    public function placeDetails(string $placeId, ?string $sessionToken = null): ?array
    {
        if ($placeId === '' || ! $this->enabled()) {
            return null;
        }

        return Cache::remember('maps:pd:'.md5($placeId), now()->addDays(30), function () use ($placeId, $sessionToken): ?array {
            $query = [];
            if ($sessionToken !== null && $sessionToken !== '') {
                $query['sessionToken'] = $sessionToken;
            }

            $res = Http::withHeaders([
                'X-Goog-Api-Key' => $this->key(),
                'X-Goog-FieldMask' => 'id,formattedAddress,location,displayName',
            ])->get(self::PLACES_BASE.'/places/'.$placeId, $query);

            if (! $res->successful()) {
                return null;
            }

            return [
                'placeId' => $res->json('id'),
                'address' => $res->json('formattedAddress'),
                'name' => $res->json('displayName.text'),
                'lat' => $res->json('location.latitude'),
                'lng' => $res->json('location.longitude'),
            ];
        });
    }

    /**
     * Find businesses matching a free-text query near a point (Places API New, Text Search). Used by contractor
     * prospecting: "roofers near 39501". More in docs/internal/audit/FindsPlaces.md.
     *
     * @param  float  $lat  centre of the search
     * @param  float  $lng  centre of the search
     * @param  int  $radiusMeters  bias radius, capped by Google at 50km
     * @return list<array<string, mixed>>
     */
    public function searchBusinesses(
        string $query,
        float $lat,
        float $lng,
        int $radiusMeters = 40000,
        int $limit = 20,
    ): array {
        $query = trim($query);
        if ($query === '' || ! $this->enabled()) {
            return [];
        }

        $radius = max(1000, min($radiusMeters, 50000));
        $cacheKey = 'maps:ts:'.md5(Str::lower($query)."|{$lat}|{$lng}|{$radius}|{$limit}");

        return Cache::remember($cacheKey, now()->addHours(6), fn (): array => $this->fetchBusinesses($query, $lat, $lng, $radius, $limit));
    }

    /**
     * Re-read the display fields for saved prospects, keyed by place id. Saved rows hold only the place id (see {@see
     * searchBusinesses}), so the name, phone and rating are fetched fresh every time the list is shown. That keeps the
     * data current AND inside Google's storage terms.
     *
     * @param  list<string>  $placeIds
     * @return array<string, array<string, mixed>>
     */
    public function businessesByIds(array $placeIds): array
    {
        $out = [];
        foreach (array_slice(array_unique($placeIds), 0, 60) as $id) {
            $details = $this->businessDetails($id);
            if ($details !== null) {
                $out[$id] = $details;
            }
        }

        return $out;
    }

    /**
     * One business's public listing. Cached for a day - long enough to be cheap
     * on a list refresh, short enough to stay within the terms.
     *
     * @return array<string, mixed>|null
     */
    public function businessDetails(string $placeId): ?array
    {
        if ($placeId === '' || ! $this->enabled()) {
            return null;
        }

        return Cache::remember('maps:biz:'.md5($placeId), now()->addDay(), function () use ($placeId): ?array {
            $res = Http::withHeaders([
                'X-Goog-Api-Key' => $this->key(),
                'X-Goog-FieldMask' => 'id,displayName,formattedAddress,nationalPhoneNumber,'
                    .'websiteUri,rating,userRatingCount,primaryTypeDisplayName,'
                    .'businessStatus,location',
            ])->get(self::PLACES_BASE.'/places/'.$placeId);

            if (! $res->successful()) {
                return null;
            }

            return [
                'place_id' => $res->json('id'),
                'name' => $res->json('displayName.text'),
                'address' => $res->json('formattedAddress'),
                'phone' => $res->json('nationalPhoneNumber'),
                'website' => $res->json('websiteUri'),
                'rating' => $res->json('rating'),
                'review_count' => $res->json('userRatingCount'),
                'category' => $res->json('primaryTypeDisplayName.text'),
                'status' => $res->json('businessStatus'),
                'lat' => $res->json('location.latitude'),
                'lng' => $res->json('location.longitude'),
            ];
        });
    }

    /**
     * Open businesses near the point that match the words, as Places text search finds them.
     *
     * @return list<array<string, mixed>>
     */
    private function fetchBusinesses(string $query, float $lat, float $lng, int $radius, int $limit): array
    {
        $res = Http::withHeaders([
            'X-Goog-Api-Key' => $this->key(),
            'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,'
                .'places.nationalPhoneNumber,places.websiteUri,places.rating,'
                .'places.userRatingCount,places.primaryTypeDisplayName,'
                .'places.businessStatus,places.location',
        ])->post(self::PLACES_BASE.'/places:searchText', [
            'textQuery' => $query,
            'maxResultCount' => max(1, min($limit, 20)),
            'locationBias' => [
                'circle' => [
                    'center' => ['latitude' => $lat, 'longitude' => $lng],
                    'radius' => $radius,
                ],
            ],
        ]);

        if (! $res->successful()) {
            return [];
        }

        return array_values($res->collect('places')
            // A closed business is not a prospect.
            ->filter(static fn (mixed $place): bool => is_array($place) && is_string($place['id'] ?? null) && data_get($place, 'businessStatus', 'OPERATIONAL') === 'OPERATIONAL')
            ->map(static fn (mixed $place): array => [
                'place_id' => data_get($place, 'id'),
                'name' => data_get($place, 'displayName.text'),
                'address' => data_get($place, 'formattedAddress'),
                'phone' => data_get($place, 'nationalPhoneNumber'),
                'website' => data_get($place, 'websiteUri'),
                'rating' => data_get($place, 'rating'),
                'review_count' => data_get($place, 'userRatingCount'),
                'category' => data_get($place, 'primaryTypeDisplayName.text'),
                'lat' => data_get($place, 'location.latitude'),
                'lng' => data_get($place, 'location.longitude'),
            ])
            ->all());

    }
}
