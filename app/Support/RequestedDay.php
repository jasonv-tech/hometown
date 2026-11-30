<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * The day a customer asked for, read out of what they typed. "Do you have a Friday, September 25th available?" is a
 * question about one specific day. More in docs/internal/audit/RequestedDay.md.
 */
final class RequestedDay
{
    private const array WEEKDAYS = [
        'sunday' => 0, 'sun' => 0, 'domingo' => 0,
        'monday' => 1, 'mon' => 1, 'lunes' => 1,
        'tuesday' => 2, 'tue' => 2, 'tues' => 2, 'martes' => 2,
        'wednesday' => 3, 'wed' => 3, 'miercoles' => 3, 'miércoles' => 3,
        'thursday' => 4, 'thu' => 4, 'thur' => 4, 'thurs' => 4, 'jueves' => 4,
        'friday' => 5, 'fri' => 5, 'viernes' => 5,
        'saturday' => 6, 'sat' => 6, 'sabado' => 6, 'sábado' => 6,
    ];

    /** The requested moment in the business timezone, or null when no day was named. */
    public static function in(string $text, ?Carbon $now = null): ?Carbon
    {
        $tz = Timezone::BUSINESS;
        $now = ($now ?? Date::now($tz))->copy()->setTimezone($tz);
        $t = mb_strtolower($text);

        $day = self::monthAndDay($t, $now)
            ?? self::numericDate($t, $now)
            ?? self::ordinalAlone($t, $now)
            ?? self::weekday($t, $now)
            ?? self::relative($t, $now);

        if (! $day instanceof Carbon) {
            return null;
        }

        [$hour, $minute] = self::timeOfDay($t);

        return $day->setTime($hour, $minute, 0);
    }

    /**
     * The day only when the message names it for certain: "next Wednesday", "Oct 7", "10/7" or
     * "tomorrow", every mention landing on one date and nothing turning it down. A weekday on its
     * own ("Wednesday works") may answer a day already offered, so it is left alone.
     */
    public static function explicit(string $text, ?Carbon $now = null): ?Carbon
    {
        $tz = Timezone::BUSINESS;
        $now = ($now ?? Date::now($tz))->copy()->setTimezone($tz);
        $t = mb_strtolower($text);
        if (preg_match('/\b(?:can\'?t|cannot|not|no|won\'?t|unable|isn\'?t|doesn\'?t)\b|\bcan[’\']t\b/u', $t) === 1) {
            return null;
        }

        [$dates, $certain] = self::mentions($t, $now);

        $distinct = array_unique(array_map(fn (?Carbon $d): string => $d?->toDateString() ?? '?', $dates));
        if (! $certain || count($distinct) !== 1 || $distinct === ['?']) {
            return null;
        }

        [$hour, $minute] = self::timeOfDay($t);

        return Date::parse(reset($distinct), $tz)->setTime($hour, $minute, 0);
    }

    /**
     * Every date the text names, and whether any of them is certain.
     *
     * @param  lowercase-string  $t
     * @return array{list<Carbon|null>, bool}
     */
    private static function mentions(string $t, Carbon $now): array
    {
        $dates = [];
        $certain = false;
        $months = MonthWords::pattern();
        $days = implode('|', array_map(preg_quote(...), array_keys(self::WEEKDAYS)));
        foreach (['/\b(?:'.$months.')\.?\s+\d{1,2}(?:st|nd|rd|th)?\b/u', '/\b\d{1,2}\s+(?:de\s+)?(?:'.$months.')\b/u'] as $pattern) {
            preg_match_all($pattern, $t, $found);
            foreach ($found[0] ?? [] as $mention) {
                $dates[] = self::monthAndDay($mention, $now);
                $certain = true;
            }
        }

        preg_match_all('/\b\d{1,2}\/\d{1,2}(?:\/\d{2,4})?\b/u', $t, $found);
        foreach ($found[0] as $mention) {
            $dates[] = self::numericDate($mention, $now);
            $certain = true;
        }

        preg_match_all('/\b(next\s+|this\s+|el\s+pr[óo]ximo\s+|pr[óo]ximo\s+|este\s+)?('.$days.')\b/u', $t, $found, PREG_SET_ORDER);
        foreach ($found as $mention) {
            $dates[] = self::weekday($mention[2] ?? '', $now);
            $certain = $certain || ($mention[1] ?? '') !== '';
        }

        preg_match_all('/\b(tomorrow|today|hoy)\b/u', $t, $found);
        foreach ($found[1] ?? [] as $mention) {
            $dates[] = self::relative($mention, $now);
            $certain = true;
        }

        return [$dates, $certain];
    }

    /** "October 9th", "Oct 9", "25 de septiembre". */
    private static function monthAndDay(string $t, Carbon $now): ?Carbon
    {
        $months = MonthWords::pattern();
        if (preg_match('/\b('.$months.')\.?\s+(\d{1,2})(st|nd|rd|th)?\b/u', $t, $m) === 1) {
            return MonthWords::onDayOf(MonthWords::number($m[1] ?? '') ?? 0, Typed::int($m[2] ?? null), $now);
        }

        if (preg_match('/\b(\d{1,2})\s+(?:de\s+)?('.$months.')\b/u', $t, $m) === 1) {
            return MonthWords::onDayOf(MonthWords::number($m[2] ?? '') ?? 0, Typed::int($m[1] ?? null), $now);
        }

        return null;
    }

    /** "9/25", "9/25/2026". */
    private static function numericDate(string $t, Carbon $now): ?Carbon
    {
        if ((preg_match('/\b(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?\b/', $t, $m) !== 1)) {
            return null;
        }

        $year = isset($m[3]) ? (int) (strlen($m[3]) === 2 ? '20'.$m[3] : $m[3]) : null;

        return MonthWords::onDayOf((int) $m[1], (int) $m[2], $now, $year);
    }

    /** "the 25th": the next 25th from now, this month if it has not passed. */
    private static function ordinalAlone(string $t, Carbon $now): ?Carbon
    {
        if ((preg_match('/\b(?:the|el)\s+(\d{1,2})(st|nd|rd|th)?\b/u', $t, $m) !== 1)) {
            return null;
        }

        $dom = (int) $m[1];
        if ($dom < 1 || $dom > 31) {
            return null;
        }

        $candidate = $now->copy()->startOfDay()->day(min($dom, $now->daysInMonth));
        if ($candidate->lt($now->copy()->startOfDay()) || $candidate->day !== $dom) {
            $candidate = $now->copy()->startOfDay()->addMonthNoOverflow()->day(1);
            if ($dom > $candidate->daysInMonth) {
                return null;
            }

            $candidate = $candidate->day($dom);
        }

        return $candidate;
    }

    /** "Friday", "next Monday", "this Saturday": the next such day, never today. */
    private static function weekday(string $t, Carbon $now): ?Carbon
    {
        $days = implode('|', array_map(preg_quote(...), array_keys(self::WEEKDAYS)));
        if ((preg_match('/\b(?:next\s+|this\s+|el\s+|este\s+|próximo\s+|proximo\s+)?('.$days.')\b/u', $t, $m) !== 1)) {
            return null;
        }

        $dow = self::WEEKDAYS[$m[1] ?? ''] ?? null;
        if ($dow === null) {
            return null;
        }

        $candidate = $now->copy()->startOfDay();
        do {
            $candidate->addDay();
        } while ($candidate->dayOfWeek !== $dow);

        return $candidate;
    }

    private static function relative(string $t, Carbon $now): ?Carbon
    {
        if (preg_match('/\b(tomorrow|mañana|manana)\b/u', $t) === 1) {
            return $now->copy()->startOfDay()->addDay();
        }

        if (preg_match('/\b(today|hoy)\b/u', $t) === 1) {
            return $now->copy()->startOfDay();
        }

        return null;
    }

    /** @return array{0:int, 1:int} hour and minute */
    private static function timeOfDay(string $t): array
    {
        return self::clockTime($t) ?? match (true) {
            preg_match('/\b(afternoon|tarde)\b/u', $t) === 1 => [13, 0],
            preg_match('/\b(evening|noche)\b/u', $t) === 1 => [16, 0],
            default => [9, 0],
        };
    }

    /** @return array{int, int}|null "3pm", "9:30 a.m." or "14:00" */
    private static function clockTime(string $t): ?array
    {
        if (preg_match('/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm|a\.m\.|p\.m\.)\b/u', $t, $m) === 1) {
            return [(int) $m[1] % 12 + (str_starts_with($m[3], 'p') ? 12 : 0), $m[2] !== '' ? (int) $m[2] : 0];
        }

        if (preg_match('/\b(\d{1,2}):(\d{2})\b/', $t, $m) === 1 && (int) $m[1] <= 23) {
            return [(int) $m[1], (int) $m[2]];
        }

        return null;
    }
}
