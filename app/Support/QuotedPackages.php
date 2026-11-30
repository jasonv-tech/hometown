<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The price on a provider's package: the engine's figure for this job, or none.
 */
final class QuotedPackages
{
    /**
     * @param  array<string, mixed>  $option  a provider from the search
     * @param  array{min: float|int|null, max: float|int|null, range: string|null}|null  $price  the engine's, or null when it has none
     * @return array<string, mixed>
     */
    public static function priced(array $option, ?array $price): array
    {
        if (! is_array($option['packages'] ?? null)) {
            return $option;
        }

        $option['packages'] = array_map(static fn (mixed $package): array => array_merge(Typed::keyed($package), [
            'price' => $price['min'] ?? null,
            'price_min' => $price['min'] ?? null,
            'price_max' => $price['max'] ?? null,
            'price_range' => $price['range'] ?? null,
        ]), $option['packages']);

        return $option;
    }
}
