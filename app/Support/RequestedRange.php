<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * A span of days a customer asked for, read out of what they typed, or null when it is not sure.
 * Days the customer named come first; a stretch described in words is {@see RangeInWords}.
 * Why it exists and what it reads: docs/internal/audit/RequestedRange.md.
 */
final class RequestedRange
{
    private const string DAY = '(\d{1,2})(?:st|nd|rd|th)?';

    private const string TO = '\s*(?:-|–|—|to|through|thru|till|until|and|al|a|y|hasta)\s*(?:the\s+|el\s+)?';

    /**
     * `kind` says how sure it is: `span` for days the customer named ("12th-18th October", "the week of the 12th"),
     * `week` for a stretch described in words ("the second week", "next week", "in October"), which a single day named
     * in the same message outranks.
     *
     * @param  list<string>  $earlier  the customer's previous messages, newest first
     * @return array{start: Carbon, end: Carbon, label: string, kind: string}|null in the business timezone, from 00:00 to 23:59:59
     */
    public static function in(string $text, array $earlier = [], ?Carbon $now = null): ?array
    {
        $now = ($now ?? Date::now(Timezone::BUSINESS))->copy()->setTimezone(Timezone::BUSINESS);
        $said = MonthWords::clean($text);

        $kind = 'span';
        $span = self::namedDays($said, $earlier, $now) ?? self::numericSpan($said, $now) ?? self::weekAround($said, $earlier, $now);
        if (! $span instanceof DaySpan) {
            $kind = 'week';
            $span = RangeInWords::in($said, $earlier, $now);
        }

        $today = $now->copy()->startOfDay();
        if (! $span instanceof DaySpan || $span->end->lt($today)) {
            return null;
        }

        $ahead = new DaySpan($span->start->max($today), $span->end);
        if ($ahead->start->gt($ahead->end)) {
            return null;
        }

        return ['start' => $ahead->start->copy()->startOfDay(), 'end' => $ahead->end->copy()->endOfDay(), 'label' => $ahead->label(), 'kind' => $kind];
    }

    /**
     * "Oct 12-18", "12th-18th October", "between the 12th and the 18th", "del 12 al 18 de octubre".
     *
     * @param  list<string>  $earlier
     */
    private static function namedDays(string $said, array $earlier, Carbon $now): ?DaySpan
    {
        $months = MonthWords::pattern();

        // Month first: October 12-18, Oct 12th to the 18th, Oct 12 through Oct 18
        if (preg_match('/\b('.$months.')\.?\s+'.self::DAY.self::TO.'(?:('.$months.')\.?\s+)?'.self::DAY.'\b(?!\s*(?:am|pm|a\.m|p\.m|:|o\'clock|hrs|hours))/u', $said, $m) === 1) {
            $startMonth = MonthWords::number($m[1] ?? '') ?? 0;

            return DaySpan::between($startMonth, self::group($m, 2), MonthWords::number($m[3] ?? '') ?? $startMonth, self::group($m, 4), $now);
        }

        // Days first: 12th-18th October, 12 to 18 of October, del 12 al 18 de octubre
        if (preg_match('/\b(?:from\s+|del\s+|de\s+)?(?:the\s+|el\s+)?'.self::DAY.self::TO.self::DAY.'\s+(?:of\s+|de\s+)?('.$months.')\b/u', $said, $m) === 1) {
            $month = MonthWords::number($m[3] ?? '') ?? 0;

            return DaySpan::between($month, self::group($m, 1), $month, self::group($m, 2), $now);
        }

        return self::daysWithoutAMonth($said, $earlier, $now);
    }

    /**
     * "between the 12th and the 18th": the month comes from earlier in the conversation, or it is the next such span.
     * Two bare numbers are as likely to be hours ("between 2 and 4 pm"), so they count only as ordinals or "del 12 al 18".
     *
     * @param  list<string>  $earlier
     */
    private static function daysWithoutAMonth(string $said, array $earlier, Carbon $now): ?DaySpan
    {
        $patterns = [
            '/\b(?:between|from)\s+(?:the\s+)?(\d{1,2})(?:st|nd|rd|th)\s*(?:-|to|through|thru|till|until|and)\s*(?:the\s+)?(\d{1,2})(?:st|nd|rd|th)?\b/u',
            '/\b(?:between|from)\s+(?:the\s+)?(\d{1,2})\s*(?:-|to|through|thru|till|until|and)\s*(?:the\s+)?(\d{1,2})(?:st|nd|rd|th)\b/u',
            '/\bdel\s+(\d{1,2})\s+al\s+(\d{1,2})\b/u',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $said, $m) === 1) {
                [$first, $last] = [self::group($m, 1), self::group($m, 2)];
                $month = MonthWords::lastNamedIn($earlier) ?? ($last >= $first ? MonthWords::nextDay($first, $now)?->month : null);

                return $month !== null ? DaySpan::between($month, $first, $month, $last, $now) : null;
            }
        }

        return null;
    }

    /** "10/12-10/18", "10/12 - 10/18". */
    private static function numericSpan(string $said, Carbon $now): ?DaySpan
    {
        if (preg_match('/\b(\d{1,2})\/(\d{1,2})\s*(?:-|–|to|through|al|a)\s*(\d{1,2})\/(\d{1,2})\b/u', $said, $m) !== 1) {
            return null;
        }

        return DaySpan::between(self::group($m, 1), self::group($m, 2), self::group($m, 3), self::group($m, 4), $now);
    }

    /**
     * "the week of the 12th", "week of October 12", "la semana del 12".
     *
     * @param  list<string>  $earlier
     */
    private static function weekAround(string $said, array $earlier, Carbon $now): ?DaySpan
    {
        $months = MonthWords::pattern();
        if (preg_match('/\b(?:week|semana)\s+(?:of|del|de)\s+(?:the\s+|el\s+)?(?:('.$months.')\.?\s+)?(\d{1,2})(?:st|nd|rd|th)?(?:\s+(?:of\s+|de\s+)?('.$months.'))?\b/u', $said, $m) !== 1) {
            return null;
        }

        $month = MonthWords::number($m[1] ?? '') ?? MonthWords::number($m[3] ?? '') ?? MonthWords::lastNamedIn($earlier);
        $day = self::group($m, 2);
        $date = $month !== null ? MonthWords::onDay($month, $day, $now) : MonthWords::nextDay($day, $now);

        return $date instanceof Carbon ? DaySpan::weekOf($date) : null;
    }

    /** @param  array<array-key, string>  $m */
    private static function group(array $m, int $index): int
    {
        return Typed::int($m[$index] ?? null);
    }
}
