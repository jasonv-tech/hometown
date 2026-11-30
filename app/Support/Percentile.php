<?php

declare(strict_types=1);

namespace App\Support;

/** The value under which a share of the readings fall, by the nearest-rank method. */
final class Percentile
{
    /** @param list<int> $values milliseconds, or any reading; null when there is none */
    public static function p95(array $values): ?int
    {
        if ($values === []) {
            return null;
        }

        sort($values);

        return $values[(int) ceil(0.95 * count($values)) - 1] ?? null;
    }
}
