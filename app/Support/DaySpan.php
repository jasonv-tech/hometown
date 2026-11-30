<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/** A run of whole days, first and last included. */
final readonly class DaySpan
{
    /** A span longer than this is not a request for a time, it is a misreading. */
    private const int LONGEST = 45;

    public function __construct(public Carbon $start, public Carbon $end) {}

    /** From one month and day to another; "Dec 28 - Jan 3" ends in the year after it starts. */
    public static function between(int $startMonth, int $startDay, int $endMonth, int $endDay, Carbon $now): ?self
    {
        $start = MonthWords::onDay($startMonth, $startDay, $now);
        $end = MonthWords::onDay($endMonth, $endDay, $now);
        if (! $start instanceof Carbon || ! $end instanceof Carbon) {
            return null;
        }

        while ($end->lt($start)) {
            $end = $end->addYear();
        }

        return $start->diffInDays($end) > self::LONGEST ? null : new self($start, $end);
    }

    /** The Monday to Sunday week a day falls in. */
    public static function weekOf(Carbon $day): self
    {
        return new self($day->copy()->startOfWeek(Carbon::MONDAY), $day->copy()->endOfWeek(Carbon::SUNDAY));
    }

    /** The Nth Monday to Sunday week of a month, clipped to the month; -1 is the last. */
    public static function nthWeek(int $month, int $n, Carbon $now): ?self
    {
        $first = MonthWords::firstOf($month, $now);
        $last = $first->copy()->endOfMonth()->startOfDay();

        if ($n === -1) {
            return new self($last->copy()->startOfWeek(Carbon::MONDAY)->max($first), $last);
        }

        $start = $first->copy()->startOfWeek(Carbon::MONDAY)->addWeeks($n - 1);
        if ($start->gt($last)) {
            return null;
        }

        return new self($start->max($first), $start->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay()->min($last));
    }

    public function label(): string
    {
        if ($this->start->isSameDay($this->end)) {
            return $this->start->format('D M j');
        }

        return $this->start->month === $this->end->month
            ? $this->start->format('M j').'-'.$this->end->format('j')
            : $this->start->format('M j').' - '.$this->end->format('M j');
    }
}
