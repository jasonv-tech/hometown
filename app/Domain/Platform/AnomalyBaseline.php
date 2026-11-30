<?php

declare(strict_types=1);

namespace App\Domain\Platform;

/** What a key usually does, from its own history: the 95th percentile and the mean of a series. */
final class AnomalyBaseline
{
    /**
     * Nearest-rank 95th percentile; zero for an empty series.
     *
     * @param  list<int|float>  $values
     */
    public static function p95(array $values): float
    {
        if ($values === []) {
            return 0.0;
        }

        sort($values);
        $rank = (int) ceil(0.95 * count($values));

        return (float) ($values[max(0, $rank - 1)] ?? 0);
    }

    /** @param list<int|float> $values */
    public static function mean(array $values): float
    {
        return $values === [] ? 0.0 : array_sum($values) / count($values);
    }
}
