<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A quote may never imply an hourly labor rate no contractor could work for. The assistant prices jobs by matching them
 * to a row in the pricing guidelines. When a job has no row, it borrows the nearest-sounding one, and the
 * nearest-sounding row is not always the nearest job. More in docs/internal/audit/LaborFloor.md.
 */
final class LaborFloor
{
    /**
     * Used when nothing valid is configured. Chosen against real production output rather than picked round: fence
     * builds were implying $25-36/hr, while *painting* the same fence implied $50/hr and was correct by the guidelines'
     * own numbers. More in docs/internal/audit/LaborFloor.md.
     */
    private const float DEFAULT_MIN_HOURLY = 45.0;

    /**
     * The lowest hourly labor rate a quote is allowed to imply. Their own guidelines put general handyman work at
     * $75-100/hr, so this is far under even the cheapest legitimate row. It exists to catch $30/hr, not to argue about
     * $70.
     */
    public static function minHourly(): float
    {
        $raw = config('pricing.labor_floor.min_hourly', self::DEFAULT_MIN_HOURLY);

        $rate = is_numeric($raw) ? (float) $raw : self::DEFAULT_MIN_HOURLY;

        return $rate > 0 ? $rate : self::DEFAULT_MIN_HOURLY;
    }

    /**
     * Raise a price band that implies less than the floor for the hours given; unchanged with no hours, no price, or a
     * rate already fine. Never lowers a price: quoting high is a business decision, quoting below cost is a bug.
     *
     * @param  float|null  $hours  What the estimator said the job takes.
     * @param  float|null  $rate  The contractor's own rate, when a job is already routed to one. Falls back to the national floor for marketplace-wide quotes where no contractor has been chosen yet.
     * @return array{0: float|null, 1: float|null, 2: bool} [min, max, wasRaised]
     */
    public static function apply(
        ?float $min,
        ?float $max,
        ?float $hours,
        ?float $rate = null,
    ): array {
        if ($min === null || $min <= 0 || $hours === null || $hours <= 0) {
            return [$min, $max, false];
        }

        // A contractor's own rate is the truth for their own job, but only upward: someone who charges $40/hr has
        // decided that, and the platform does not mark their work up. Below the national floor the floor holds, because
        // it protects the whole marketplace.
        $floorRate = $rate !== null && $rate > 0
            ? max($rate, self::minHourly())
            : self::minHourly();

        $floor = round($hours * $floorRate, 2);

        if ($min >= $floor) {
            return [$min, $max, false];
        }

        // Keep the spread the band already had rather than snapping to a fixed
        // one: a wide band on a vague job is information, and flattening every
        // corrected quote to exactly +20% would hide that.
        $spread = ($max !== null && $max > $min) ? $max / $min : 1.20;

        return [$floor, round($floor * $spread, 2), true];
    }

    /**
     * What a band implies per hour, or null when that cannot be computed.
     * Used for logging so a corrected quote says how wrong it was.
     */
    public static function impliedHourly(?float $min, ?float $hours): ?float
    {
        if ($min === null || $hours === null || $hours <= 0) {
            return null;
        }

        return round($min / $hours, 2);
    }
}
