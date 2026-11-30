<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Throwable;

/** Months as customers write them, in English and Spanish, and the dates a month and a day name from today. */
final class MonthWords
{
    public const array NUMBERS = [
        'january' => 1, 'jan' => 1, 'enero' => 1,
        'february' => 2, 'feb' => 2, 'febrero' => 2,
        'march' => 3, 'mar' => 3, 'marzo' => 3,
        'april' => 4, 'apr' => 4, 'abril' => 4,
        'may' => 5, 'mayo' => 5,
        'june' => 6, 'jun' => 6, 'junio' => 6,
        'july' => 7, 'jul' => 7, 'julio' => 7,
        'august' => 8, 'aug' => 8, 'agosto' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9, 'septiembre' => 9,
        'october' => 10, 'oct' => 10, 'octubre' => 10,
        'november' => 11, 'nov' => 11, 'noviembre' => 11,
        'december' => 12, 'dec' => 12, 'diciembre' => 12,
    ];

    /** The month names as one regex alternation, longest first so "sept" is not read as "sep" and a "t". */
    public static function pattern(): string
    {
        $names = array_keys(self::NUMBERS);
        usort($names, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return implode('|', array_map(preg_quote(...), $names));
    }

    public static function number(string $word): ?int
    {
        return self::NUMBERS[$word] ?? null;
    }

    /**
     * The month named most recently in the customer's earlier messages.
     *
     * @param  list<string>  $messages  newest first
     */
    public static function lastNamedIn(array $messages): ?int
    {
        foreach ($messages as $message) {
            if (preg_match_all('/\b('.self::pattern().')\b/u', self::clean($message), $m) > 0) {
                return self::number($m[1][0] ?? '');
            }
        }

        return null;
    }

    /** The 1st of that month this year, or next year's when the month is over. */
    public static function firstOf(int $month, Carbon $now): Carbon
    {
        $first = Date::create($now->year, $month, 1, 0, 0, 0, $now->timezone);

        return $first->copy()->endOfMonth()->lt($now->copy()->startOfDay()) ? $first->addYear() : $first;
    }

    /** That day of that month, this year or next, or null when the month has no such day. */
    public static function onDay(int $month, int $day, Carbon $now): ?Carbon
    {
        if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return null;
        }

        $first = self::firstOf($month, $now);

        return $day <= $first->daysInMonth ? $first->copy()->day($day) : null;
    }

    /** The next date with that day of the month, this month or the next. */
    public static function nextDay(int $day, Carbon $now): ?Carbon
    {
        if ($day < 1 || $day > 31) {
            return null;
        }

        $today = $now->copy()->startOfDay();
        foreach ([$today->copy()->startOfMonth(), $today->copy()->startOfMonth()->addMonthNoOverflow()] as $month) {
            $date = $day <= $month->daysInMonth ? $month->copy()->day($day) : null;
            if ($date !== null && $date->gte($today)) {
                return $date;
            }
        }

        return null;
    }

    /** That day of that month in the year given, or the next one ahead when no year is given; null when it does not exist. */
    public static function onDayOf(int $month, int $day, Carbon $now, ?int $year = null): ?Carbon
    {
        if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return null;
        }

        try {
            $candidate = Date::create($year ?? $now->year, $month, 1, 0, 0, 0, $now->timezone);
        } catch (Throwable) {
            return null;
        }

        if ($day > $candidate->daysInMonth) {
            return null;
        }

        $candidate = $candidate->day($day);

        // No year given and the date has passed: they mean next year's.
        return $year === null && $candidate->lt($now->copy()->startOfDay()) ? $candidate->addYear() : $candidate;
    }

    /** Lower case, with curly quotes and long dashes made plain, as every pattern expects. */
    public static function clean(string $text): string
    {
        return mb_strtolower(str_replace(["\u{2019}", "\u{2013}", "\u{2014}"], ["'", '-', '-'], $text));
    }
}
