<?php

declare(strict_types=1);

namespace App\Support;

/** Reads however many hours a model wrote. More in docs/internal/audit/Duration.md. */
final class Duration
{
    /**
     * Hours as a float, or null when the value says nothing useful. Accepts: 3, 3.5, "3", "3.5", "3h", "3 h", "3 hrs",
     * "3 hours", "2-3h" and "2 to 3 hours" (the upper bound wins, under-reading the hours is what disarms the floor, so
     * ambiguity resolves upward), "90 minutes", "1.5 days". Rejects prose with no number in it.
     */
    public static function parseHours(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return $value > 0 ? (float) $value : null;
        }

        $text = is_string($value) ? strtolower(trim($value)) : '';

        // Every number in the string, in order. A range like "2-3h" gives two and the largest wins, because reading a
        // job as shorter than it is makes an underpriced quote look reasonable.
        if ((preg_match_all('/\d+(?:[.,]\d+)?/', $text, $matches) < 1)) {
            return null;
        }

        $numbers = array_map(
            static fn (string $n): float => (float) str_replace(',', '.', $n),
            $matches[0],
        );
        $hours = $numbers === [] ? 0.0 : max($numbers);

        if ($hours <= 0) {
            return null;
        }

        // Unit, judged by the whole string rather than a suffix: "90 minutes" and "1.5 days" arrive often enough.
        $hours *= self::perUnit($text);

        return $hours > 0 ? round($hours, 4) : null;
    }

    /** Hours in one of the unit the text is in; a day is a working day of 8 hours, not 24. */
    private static function perUnit(string $text): float
    {
        return match (true) {
            preg_match('/\b(min|mins|minute|minutes)\b/', $text) === 1 => 1 / 60,
            preg_match('/\b(day|days)\b/', $text) === 1 => 8.0,
            default => 1.0,
        };
    }
}
