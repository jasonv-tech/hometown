<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** The arithmetic of a quiet window: minutes from local midnight, wrapping past midnight, opened by the wall clock. */
final class QuietHours
{
    /** Minutes from local midnight, 21:00. */
    public const int DEFAULT_START = 21 * 60;

    /** Minutes from local midnight, 08:00. */
    public const int DEFAULT_END = 8 * 60;

    /** How long before the working day starts, and after it ends, the phone may ring. */
    public const int MARGIN = 60;

    /** Whether a local time falls in the window; one that wraps past midnight is late evening or early morning. */
    public static function covers(int $start, int $end, CarbonImmutable $local): bool
    {
        $minutes = $local->hour * 60 + $local->minute;

        return $start <= $end ? ($minutes >= $start && $minutes < $end) : ($minutes >= $start || $minutes < $end);
    }

    /** How long to hold a text to someone with no account: the default window, where the business is. */
    public static function holdSecondsForAGuest(?CarbonInterface $at = null): int
    {
        $now = $at instanceof CarbonInterface ? CarbonImmutable::parse($at) : CarbonImmutable::now();
        $local = $now->setTimezone(Timezone::BUSINESS);

        return self::covers(self::DEFAULT_START, self::DEFAULT_END, $local) ? self::secondsUntil(self::nextOpening($local, self::DEFAULT_END), $now) : 0;
    }

    /** The next time the local clock reads $end: by the wall clock, so the day the clocks fall back still opens at 8:00. */
    public static function nextOpening(CarbonImmutable $local, int $end): CarbonImmutable
    {
        $opening = $local->startOfDay()->setTime(intdiv($end, 60), $end % 60);

        return $opening->lessThanOrEqualTo($local) ? $opening->addDay() : $opening;
    }

    /** Seconds until the opening, rounded up: truncated, a text held for 8:00 went out at 7:59:59. */
    public static function secondsUntil(CarbonImmutable $opening, ?CarbonInterface $at): int
    {
        $now = $at instanceof CarbonInterface ? CarbonImmutable::parse($at) : CarbonImmutable::now();

        return max(0, (int) ceil($now->diffInSeconds($opening, absolute: false)));
    }

    /**
     * The earliest start and latest end of a set of "HH:MM" slots.
     *
     * @param  iterable<mixed>  $slots
     * @return array{int, int}|null
     */
    public static function span(iterable $slots): ?array
    {
        $first = null;
        $last = null;
        foreach ($slots as $slot) {
            [$start, $end] = self::slot($slot) ?? [null, null];
            if ($start !== null && $end !== null) {
                $first = min($first ?? $start, $start);
                $last = max($last ?? $end, $end);
            }
        }

        return $first === null || $last === null ? null : [$first, $last];
    }

    /** @return array{int, int}|null a slot's start and end in minutes, null when it does not end after it starts */
    private static function slot(mixed $slot): ?array
    {
        $start = self::minutes(data_get($slot, 'start'));
        $end = self::minutes(data_get($slot, 'end'));

        return $start !== null && $end !== null && $end > $start ? [$start, $end] : null;
    }

    private static function minutes(mixed $hhmm): ?int
    {
        if (! is_string($hhmm) || preg_match('/^(\d{1,2}):(\d{2})/', $hhmm, $m) !== 1) {
            return null;
        }

        $minutes = (int) $m[1] * 60 + (int) $m[2];

        return $minutes >= 0 && $minutes <= 24 * 60 ? min(1439, $minutes) : null;
    }
}
