<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/** A day's working windows, read from the hours a pro declared, and when a job that starts inside them is done. */
final class WorkingDay
{
    /** 8 AM to 6 PM on weekdays: the day of a pro who has not set hours, and of an admin company. */
    public const array DEFAULT_HOURS = [['start' => '08:00', 'end' => '18:00']];

    /**
     * The windows that apply on the day, earliest first and never overlapping. A window may name its weekday (`day`) or
     * weekdays (`days`); one without `start` or `end` runs from 7 AM to 9 PM.
     *
     * @param  list<array<array-key, mixed>>  $hours
     * @return list<array{0: Carbon, 1: Carbon}>
     */
    public static function windows(array $hours, Carbon $day, string $tz): array
    {
        $windows = [];
        foreach ($hours as $window) {
            if (! self::appliesTo($window, $day)) {
                continue;
            }

            $opens = Date::parse($day->toDateString().' '.Typed::string($window['start'] ?? null, '07:00'), $tz);
            $closes = Date::parse($day->toDateString().' '.Typed::string($window['end'] ?? null, '21:00'), $tz);
            if ($opens->lt($closes)) {
                $windows[] = [$opens, $closes];
            }
        }

        usort($windows, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        return self::merged($windows);
    }

    /**
     * Only the start has to be inside a window: a split day would otherwise refuse every long job, and a job offered
     * an hour before closing would stop being bookable.
     *
     * @param  list<array{0: Carbon, 1: Carbon}>  $windows
     */
    public static function startsInside(array $windows, Carbon $start): bool
    {
        return array_any($windows, static fn (array $window): bool => $start->gte($window[0]) && $start->lt($window[1]));
    }

    /**
     * When a job started at $start is done, or null when it cannot start then. It stays inside a window it fits in,
     * goes on after the break when it is longer, and must be done by closing; a job longer than the whole day starts
     * only when the day opens.
     *
     * @param  list<array{0: Carbon, 1: Carbon}>  $windows
     */
    public static function jobEnds(array $windows, Carbon $start, int $minutes): ?Carbon
    {
        if ($windows === []) {
            return null;
        }

        $working = array_sum(array_map(static fn (array $window): int => (int) $window[0]->diffInMinutes($window[1]), $windows));
        if ($minutes > $working) {
            return $start->equalTo($windows[0][0]) ? $start->copy()->addMinutes($minutes) : null;
        }

        foreach ($windows as $i => [$opens, $closes]) {
            if ($start->gte($opens) && $start->lt($closes)) {
                return self::endsFrom(array_slice($windows, $i), $start, $minutes);
            }
        }

        return null;
    }

    /**
     * From a start inside the first window: done in it when it fits, refused when it would fit in that window had it
     * started earlier, otherwise carried over the next windows.
     *
     * @param  list<array{0: Carbon, 1: Carbon}>  $windows
     */
    private static function endsFrom(array $windows, Carbon $start, int $minutes): ?Carbon
    {
        [$opens, $closes] = array_shift($windows) ?? [$start, $start];
        if ($start->copy()->addMinutes($minutes)->lte($closes)) {
            return $start->copy()->addMinutes($minutes);
        }

        if ($minutes <= (int) $opens->diffInMinutes($closes)) {
            return null;
        }

        $left = $minutes - (int) $start->diffInMinutes($closes);
        foreach ($windows as [$nextOpens, $nextCloses]) {
            $room = (int) $nextOpens->diffInMinutes($nextCloses);
            if ($left <= $room) {
                return $nextOpens->copy()->addMinutes($left);
            }

            $left -= $room;
        }

        return null;
    }

    /** @param  array<array-key, mixed>  $window */
    private static function appliesTo(array $window, Carbon $day): bool
    {
        if (isset($window['day'])) {
            return Typed::int($window['day']) === $day->dayOfWeekIso;
        }

        if (isset($window['days'])) {
            $days = is_array($window['days']) ? $window['days'] : [$window['days']];

            return in_array($day->dayOfWeekIso, array_map(Typed::int(...), $days), true);
        }

        return true;
    }

    /**
     * @param  list<array{0: Carbon, 1: Carbon}>  $windows  earliest first
     * @return list<array{0: Carbon, 1: Carbon}>
     */
    private static function merged(array $windows): array
    {
        $merged = [];
        foreach ($windows as [$opens, $closes]) {
            $last = array_key_last($merged);
            if ($last !== null && $opens->lte($merged[$last][1])) {
                $merged[$last][1] = $closes->max($merged[$last][1]);

                continue;
            }

            $merged[] = [$opens, $closes];
        }

        return $merged;
    }
}
