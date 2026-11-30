<?php

declare(strict_types=1);

namespace App\Services\App;

use App\Support\Typed;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Live retail pricing for AI-estimated materials (docs/13). Home Depot and Lowes have no public API, so SerpApi's
 * `home_depot` / `lowes` engines read live retail prices from the public web. More in
 * docs/internal/audit/LiveMaterialPricingService.md.
 */
/**
 * @phpstan-type Priced array{unit_price: float, store: string, product_url: ?string, thumbnail: ?string, sku: ?string, pack_size: ?float}
 */
final class LiveMaterialPricingService
{
    private const int CACHE_DAYS = 7;

    private const int TIMEOUT = 8;

    public function configured(): bool
    {
        return Typed::filled(config('services.serpapi.key')) !== null;
    }

    /**
     * Enrich a material list (each {name, quantity, unit, unit_price, store?})
     * with live prices. Returns [materials, materials_total, priced_live].
     *
     * @param  array<int, array<string, mixed>>  $materials
     * @return array{materials: array<int, array<string, mixed>>, materials_total: float, priced_live: bool}
     */
    public function enrich(array $materials): array
    {
        $live = $this->configured();
        $total = 0.0;
        $anyLive = false;

        // Resolve all live lookups up front. Cached materials return instantly; the rest are fetched in ONE concurrent
        // SerpApi batch (Http::pool) instead of N sequential calls, the single biggest estimator speedup.
        $priceByName = $live
            ? $this->lookupBatch(
                array_values(array_unique(array_filter(
                    array_map(static fn (array $m): string => trim(Typed::string($m['name'] ?? '')), $materials),
                    static fn (string $name): bool => $name !== '',
                ))),
            )
            : [];

        foreach ($materials as $i => $m) {
            $name = trim(Typed::string($m['name'] ?? ''));
            $qty = Typed::float($m['quantity'] ?? 1);
            $aiPrice = Typed::float($m['unit_price'] ?? 0);

            $priced = $name !== '' ? ($priceByName[$name] ?? null) : null;

            if ($priced !== null) {
                $anyLive = true;
                [$materials[$i], $cost] = $this->withLivePrice($m, $priced, $qty);
                $total += $cost;
            } else {
                $materials[$i]['price_source'] = 'approximate';
                $total += $aiPrice * $qty;
            }
        }

        return [
            'materials' => array_values($materials),
            'materials_total' => round($total, 2),
            'priced_live' => $anyLive,
        ];
    }

    /**
     * How much is in the container the store actually sells. "BEHR 5 gal. Multi-Surface Primer" is ONE purchase, not
     * five. The model asks for a quantity in gallons; the store sells pails. Multiplying the pail's price by the
     * gallons is how a $180 bucket became $900. More in docs/internal/audit/LiveMaterialPricingService.md.
     */
    public static function packSizeIn(string $title): ?float
    {
        $t = mb_strtolower($title);

        // Units as a listing writes them: 5 gal, 5-gallon, 1 qt, 128 oz, 50 lb, 12 ft
        $units = [
            'gallon' => '(?:gal|gallon)s?',
            'quart' => '(?:qt|quart)s?',
            'ounce' => '(?:fl\.?\s?oz|oz|ounce)s?',
            'pound' => '(?:lb|pound)s?',
            'foot' => '(?:ft|foot|feet)',
        ];

        foreach ($units as $pattern) {
            if (preg_match('/([\d.]+)\s*-?\s*'.$pattern.'\b/u', $t, $m) === 1) {
                $size = (float) $m[1];

                return $size > 0 ? $size : null;
            }
        }

        return null;
    }

    /**
     * The material with the store's price, and what it costs. 5 gallons of primer priced against a 5-gallon pail is one
     * pail, not five: the quantity is reconciled with the container the store sells.
     *
     * @param  array<string, mixed>  $m
     * @param  array{unit_price: float, store: string, product_url: string|null, thumbnail: string|null, sku: string|null, pack_size: float|null}  $priced
     * @return array{0: array<string, mixed>, 1: float}
     */
    private function withLivePrice(array $m, array $priced, float $qty): array
    {
        $m = [...$m, 'unit_price' => $priced['unit_price'], 'store' => $priced['store'], 'product_url' => $priced['product_url'], 'thumbnail' => $priced['thumbnail'], 'sku' => $priced['sku'], 'price_source' => 'live'];
        $containers = $this->containersFor($qty, Typed::string($m['unit'] ?? ''), $priced['pack_size']);
        if ($containers !== $qty) {
            $m['containers'] = $containers;
            $m['pack_size'] = $priced['pack_size'];
        }

        return [$m, $priced['unit_price'] * $containers];
    }

    /**
     * How many of the store's containers this line actually needs. Only reconciles when the material's unit and the
     * container's unit are the same kind of thing; anything else is left exactly as the model asked, so an unrecognised
     * pairing can never under-order.
     */
    private function containersFor(float $qty, string $unit, ?float $packSize): float
    {
        if ($packSize === null || $packSize <= 0 || $qty <= 0) {
            return $qty;
        }

        // Only volume-and-weight style units, where a container holds several
        // of what the model counted. "each" already counts containers.
        $u = mb_strtolower(trim($unit));
        $reconcilable = ['gallon', 'gallons', 'gal', 'quart', 'quarts', 'qt',
            'ounce', 'ounces', 'oz', 'pound', 'pounds', 'lb', 'lbs',
            'foot', 'feet', 'ft', 'linear_foot', 'linear foot'];

        if (! in_array($u, $reconcilable, true)) {
            return $qty;
        }

        return (float) max(1, (int) ceil($qty / $packSize));
    }

    /**
     * Price many materials at once. Cache hits resolve with zero network; the
     * misses are fetched in a single concurrent Http::pool batch (instead of
     * one blocking call each), then parsed and cached. Returns name => priced.
     *
     * @param  array<int, string>  $names
     * @return array<string, Priced>
     */
    private function lookupBatch(array $names): array
    {
        $out = [];
        $misses = [];
        foreach ($names as $name) {
            $key = 'matprice:home_depot:'.mb_strtolower($name);
            $cached = Cache::get($key);
            // The cache keeps "no result" as false too, so a dead term is not asked again within the TTL.
            if ($cached === null) {
                $misses[$name] = $key;
            } elseif (is_array($cached)) {
                $out[$name] = $this->priced($cached);
            }
        }

        return $misses === [] ? $out : [...$out, ...$this->fetch($misses)];
    }

    /**
     * The misses, fetched in one concurrent batch and cached, "no live price" included.
     *
     * @param  array<string, string>  $misses  cache key by name
     * @return array<string, Priced>
     */
    private function fetch(array $misses): array
    {
        $out = [];
        $apiKey = config('services.serpapi.key');
        try {
            $responses = Http::pool(static fn (Pool $pool): array => array_map(
                static fn (string $name): mixed => $pool
                    ->as($name)
                    ->timeout(self::TIMEOUT)
                    ->get('https://serpapi.com/search.json', [
                        'engine' => 'home_depot',
                        'q' => $name,
                        'api_key' => $apiKey,
                    ]),
                array_keys($misses),
            ));
        } catch (Throwable $throwable) {
            Log::warning('[LiveMaterialPricing] batch pool failed', ['error' => $throwable->getMessage()]);

            return $out;
        }

        foreach ($misses as $name => $key) {
            $priced = $this->parseResponse($responses[$name] ?? null, $name);
            Cache::put($key, $priced ?? false, now()->addDays(self::CACHE_DAYS));
            if ($priced !== null) {
                $out[$name] = $priced;
            }
        }

        return $out;
    }

    /**
     * A price read back from the cache, in the shape it was written.
     *
     * @param  array<array-key, mixed>  $cached
     * @return Priced
     */
    private function priced(array $cached): array
    {
        $pack = $cached['pack_size'] ?? null;

        return [
            'unit_price' => Typed::float($cached['unit_price'] ?? null),
            'store' => Typed::string($cached['store'] ?? null, 'homedepot'),
            'product_url' => Typed::filled($cached['product_url'] ?? null),
            'thumbnail' => Typed::filled($cached['thumbnail'] ?? null),
            'sku' => Typed::filled($cached['sku'] ?? null),
            'pack_size' => $pack !== null ? Typed::float($pack) : null,
        ];
    }

    /**
     * Parse one pooled SerpApi response into a priced material (or null).
     *
     * @return Priced|null
     */
    private function parseResponse(mixed $res, string $name): ?array
    {
        try {
            if (! $res instanceof Response || ! $res->successful()) {
                return null;
            }

            $data = $res->json();
            $products = data_get($data, 'products', data_get($data, 'shopping_results', data_get($data, 'organic_results', [])));
            $products = is_array($products) ? array_filter($products, is_array(...)) : [];

            // The CHEAPEST priced result, not the first one: SerpApi ranks by relevance, which promotes sponsored and
            // premium SKUs. More in docs/internal/audit/LiveMaterialPricingService.md.
            return $this->cheapest($products);
        } catch (Throwable $throwable) {
            Log::warning('[LiveMaterialPricing] parse failed', [
                'q' => $name, 'error' => $throwable->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<array<mixed>>  $products
     * @return array{unit_price: float, store: string, product_url: string|null, thumbnail: string|null, sku: string|null, pack_size: float|null}|null
     */
    private function cheapest(array $products): ?array
    {
        $best = null;
        foreach ($products as $p) {
            $price = $this->extractPrice($p);
            if ($price === null || $price <= 0 || ($best !== null && $price >= $best['unit_price'])) {
                continue;
            }

            $best = [
                'unit_price' => $price,
                'store' => 'homedepot',
                'product_url' => Typed::filled($p['link'] ?? $p['product_link'] ?? null),
                'thumbnail' => $this->extractThumb($p),
                'sku' => Typed::filled($p['product_id'] ?? $p['item_id'] ?? $p['model_number'] ?? null),
                // How much is in the container, for reconciling against the quantity the model asked for.
                'pack_size' => self::packSizeIn(Typed::string($p['title'] ?? $p['name'] ?? '')),
            ];
        }

        return $best;
    }

    /**
     * Pull a usable image URL. Home Depot returns `thumbnails` as an array of
     * arrays (resolution variants); other shapes use a flat string.
     *
     * @param  array<array-key, mixed>  $p
     */
    private function extractThumb(array $p): ?string
    {
        $t = $p['thumbnail'] ?? $p['thumbnails'] ?? $p['image'] ?? null;
        while (is_array($t)) {
            $t = $t[0] ?? null;
        }

        return is_string($t) && str_starts_with($t, 'http') ? $t : null;
    }

    /**
     * Pull a numeric price out of SerpApi's varying price shapes.
     *
     * @param  array<array-key, mixed>  $p
     */
    private function extractPrice(array $p): ?float
    {
        foreach (['price', 'extracted_price', 'unit_price'] as $k) {
            $v = $p[$k] ?? null;
            if (is_numeric($v)) {
                return (float) $v;
            }

            if (is_string($v)) {
                $clean = preg_replace('/[^0-9.]/', '', $v);
                if ($clean !== '' && is_numeric($clean)) {
                    return (float) $clean;
                }
            }
        }

        return null;
    }
}
