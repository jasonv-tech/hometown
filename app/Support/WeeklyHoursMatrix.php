<?php

declare(strict_types=1);

namespace App\Support;

/** The week grid a pro taps in onboarding, one switch per hour from 6 AM to 8 PM, read as working windows. */
final class WeeklyHoursMatrix
{
    private const int FIRST_HOUR = 6;

    private const int LAST_HOUR = 20;

    private const array DAYS = ['monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7];

    /**
     * @param  array<array-key, mixed>  $matrix  day name => hour => on
     * @return array{work_days: list<int>, slots: list<array{day: int, start: string, end: string}>}
     */
    public static function read(array $matrix): array
    {
        $workDays = [];
        $slots = [];
        foreach ($matrix as $dayName => $hours) {
            $day = self::DAYS[$dayName] ?? null;
            if ($day === null || ! is_array($hours)) {
                continue;
            }

            foreach (self::blocks($hours) as [$opens, $closes]) {
                $workDays[$day] = $day;
                $slots[] = ['day' => $day, 'start' => sprintf('%02d:00', $opens), 'end' => sprintf('%02d:00', $closes)];
            }
        }

        ksort($workDays);

        return ['work_days' => array_values($workDays), 'slots' => $slots];
    }

    /**
     * The runs of hours switched on, as [opens, closes].
     *
     * @param  array<array-key, mixed>  $hours
     * @return list<array{0: int, 1: int}>
     */
    private static function blocks(array $hours): array
    {
        $on = [];
        foreach ($hours as $hour => $value) {
            $on[Typed::int($hour)] = ! in_array($value, [false, null, 0, 0.0, '', '0', []], true);
        }

        $blocks = [];
        $opens = null;
        for ($hour = self::FIRST_HOUR; $hour <= self::LAST_HOUR; $hour++) {
            $working = $hour < self::LAST_HOUR && ($on[$hour] ?? false);
            if ($working && $opens === null) {
                $opens = $hour;
            } elseif (! $working && $opens !== null) {
                $blocks[] = [$opens, $hour];
                $opens = null;
            }
        }

        return $blocks;
    }
}
