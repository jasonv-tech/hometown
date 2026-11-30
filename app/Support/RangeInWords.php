<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/** A stretch of days described in words: a week of a month, a week from now, part of a month or a whole month. */
final class RangeInWords
{
    private const array ORDINALS = [
        '1st' => 1, 'first' => 1, 'primera' => 1, 'primer' => 1,
        '2nd' => 2, 'second' => 2, 'segunda' => 2, 'segundo' => 2,
        '3rd' => 3, 'third' => 3, 'tercera' => 3, 'tercer' => 3,
        '4th' => 4, 'fourth' => 4, 'cuarta' => 4, 'cuarto' => 4,
        '5th' => 5, 'fifth' => 5, 'quinta' => 5, 'quinto' => 5,
        'last' => -1, 'ultima' => -1, 'última' => -1,
    ];

    private const array COUNTS = ['one' => 1, 'a' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'dos' => 2, 'tres' => 3];

    /**
     * @param  string  $text  already cleaned by {@see MonthWords::clean()}
     * @param  list<string>  $earlier  the customer's previous messages, newest first
     */
    public static function in(string $text, array $earlier, Carbon $now): ?DaySpan
    {
        return self::weekOfMonth($text, $earlier, $now)
            ?? self::weekFromNow($text, $now)
            ?? self::partOfMonth($text, $now)
            ?? self::wholeMonth($text, $now);
    }

    /**
     * "2nd week of October", "last week of Oct", "la segunda semana de octubre", "third week?".
     *
     * @param  list<string>  $earlier
     */
    private static function weekOfMonth(string $text, array $earlier, Carbon $now): ?DaySpan
    {
        $ordinals = implode('|', array_map(preg_quote(...), array_keys(self::ORDINALS)));
        $pattern = '/\b(?:the\s+|la\s+)?('.$ordinals.')\s+(?:full\s+)?(?:week|semana)(?:\s+(?:of|in|de|del\s+mes\s+de)\s+('.MonthWords::pattern().'))?\b/u';
        if (preg_match($pattern, $text, $m) !== 1) {
            return null;
        }

        $n = self::ORDINALS[$m[1] ?? ''] ?? 0;
        $named = MonthWords::number($m[2] ?? '');
        // "last week" on its own is the week gone by; it is a week of a month only with the month named.
        if ($n === 0 || ($n === -1 && $named === null)) {
            return null;
        }

        $month = $named ?? MonthWords::lastNamedIn($earlier);
        if ($month !== null) {
            return DaySpan::nthWeek($month, $n, $now);
        }

        // "the second week" with no month anywhere: this month's if that week is still ahead, otherwise next month's.
        $thisMonth = DaySpan::nthWeek($now->month, $n, $now);

        return $thisMonth instanceof DaySpan && $thisMonth->end->gte($now->copy()->startOfDay())
            ? $thisMonth
            : DaySpan::nthWeek($now->copy()->startOfMonth()->addMonth()->month, $n, $now);
    }

    /** "next week", "this week", "the week after next", "in two weeks", "la próxima semana". */
    private static function weekFromNow(string $text, Carbon $now): ?DaySpan
    {
        $weeks = self::weeksAhead($text);

        return $weeks !== null ? DaySpan::weekOf($now->copy()->startOfDay()->startOfWeek(Carbon::MONDAY)->addWeeks($weeks)) : null;
    }

    private static function weeksAhead(string $text): ?int
    {
        if (preg_match('/\b(?:the\s+)?week\s+after\s+next\b/u', $text) === 1) {
            return 2;
        }

        if (preg_match('/\bin\s+(one|a|two|three|four|\d)\s+weeks?\b|\ben\s+(dos|tres|\d)\s+semanas\b/u', $text, $m) === 1) {
            $word = $m[1] !== '' ? $m[1] : ($m[2] ?? '');
            $n = ctype_digit($word) ? Typed::int($word) : (self::COUNTS[$word] ?? 0);

            return $n >= 1 && $n <= 8 ? $n : null;
        }

        return match (true) {
            preg_match('/\b(?:next\s+week|pr[oó]xima\s+semana|semana\s+que\s+viene|siguiente\s+semana)\b/u', $text) === 1 => 1,
            preg_match('/\b(?:this\s+week|esta\s+semana)\b/u', $text) === 1 => 0,
            default => null,
        };
    }

    /** "mid October", "early November", "end of October", "a mediados de octubre". */
    private static function partOfMonth(string $text, Carbon $now): ?DaySpan
    {
        $pattern = '/\b(early|beginning\s+of|start\s+of|mid|middle\s+of|late|end\s+of|principios\s+de|mediados\s+de|finales\s+de|fines\s+de)[\s-]+('.MonthWords::pattern().')\b/u';
        $month = preg_match($pattern, $text, $m) === 1 ? MonthWords::number($m[2] ?? '') : null;
        if ($month === null) {
            return null;
        }

        $first = MonthWords::firstOf($month, $now);
        $part = $m[1] ?? '';

        return match (true) {
            preg_match('/^(early|beginning|start|principios)/u', $part) === 1 => new DaySpan($first, $first->copy()->day(10)),
            preg_match('/^(mid|middle|mediados)/u', $part) === 1 => new DaySpan($first->copy()->day(10), $first->copy()->day(20)),
            default => new DaySpan($first->copy()->day(20), $first->copy()->endOfMonth()->startOfDay()),
        };
    }

    /** "sometime in October", "any day in November", "anytime in October", "en octubre". */
    private static function wholeMonth(string $text, Carbon $now): ?DaySpan
    {
        $pattern = '/\b(?:(?:sometime|some\s+time|anytime|any\s+time|any\s+day|any\s+week|during|within)\s+(?:in\s+)?|(?:in|durante)\s+(?:the\s+month\s+of\s+|el\s+mes\s+de\s+)?)('.MonthWords::pattern().')\b(?!\.?\s*\d)/u';
        $month = preg_match($pattern, $text, $m) === 1 ? MonthWords::number($m[1] ?? '') : null;
        if ($month === null) {
            return null;
        }

        $first = MonthWords::firstOf($month, $now);

        return new DaySpan($first, $first->copy()->endOfMonth()->startOfDay());
    }
}
