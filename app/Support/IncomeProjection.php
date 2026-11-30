<?php

declare(strict_types=1);

namespace App\Support;

/** What a monthly goal means in hours and jobs at the rates the pro set, at two hours a job. */
final class IncomeProjection
{
    /**
     * @param  array<array-key, mixed>  $rates  hourly rate per skill
     * @return array{monthly_goal: float, avg_hourly_rate: float, hours_per_month: float, hours_per_week: float, jobs_per_week: float, yearly_projection: float}
     */
    public static function for(?float $monthlyGoal, array $rates): array
    {
        $goal = $monthlyGoal ?? 4000.0;
        $rates = array_map(Typed::float(...), $rates);
        $average = $rates !== [] ? array_sum($rates) / count($rates) : 50.0;
        $hoursPerMonth = $average > 0 ? $goal / $average : 0.0;
        $hoursPerWeek = $hoursPerMonth / 4;

        return [
            'monthly_goal' => $goal,
            'avg_hourly_rate' => round($average, 2),
            'hours_per_month' => round($hoursPerMonth, 1),
            'hours_per_week' => round($hoursPerWeek, 1),
            'jobs_per_week' => ceil($hoursPerWeek / 2),
            'yearly_projection' => $goal * 12,
        ];
    }
}
