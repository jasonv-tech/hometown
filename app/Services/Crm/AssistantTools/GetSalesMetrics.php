<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\Appointment;
use App\Models\Deal;
use App\Models\Payment;
use App\Support\Timezone;
use Illuminate\Support\Carbon;
use Override;

/**
 * What Homie tells a pro who asks how the business is doing. It counts as the home page does: the business's own days,
 * the work done by what each finished job was charged, the money collected by the day it came in, and the finished jobs
 * with no price yet, which the work done leaves out and Homie can name.
 */
class GetSalesMetrics extends AssistantTool
{
    #[Override]
    public function __invoke(int $companyId, array $params): array
    {
        $period = self::period($params);
        [$start, $end] = $this->periodOf($period);

        // The rows are stored in UTC; the dates Homie gives stay the business's.
        [$from, $to] = [$start->copy()->utc(), $end->copy()->utc()];
        $collected = Payment::collectedCents($companyId, $from, $to);

        $completed = Appointment::where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereBetween('scheduled_at', [$from, $to]);
        $completedJobs = (clone $completed)->count();
        // One finished with only an estimate has no price yet: it counts once the pro gives it.
        $priced = (clone $completed)->where('price', '>', 0);
        $pricedJobs = (clone $priced)->count();
        $workDone = (int) round((float) (clone $priced)->sum('price') * 100);

        [$dealsWon, $dealsLost, $winRate] = $this->dealsOf($companyId, $from, $to);

        return [
            'period' => $period,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'work_done' => '$'.number_format($workDone / 100, 2),
            'work_done_cents' => $workDone,
            'collected' => '$'.number_format($collected / 100, 2),
            'collected_cents' => $collected,
            'completed_jobs' => $completedJobs,
            'unpriced_jobs' => $completedJobs - $pricedJobs,
            'deals_won' => $dealsWon,
            'deals_lost' => $dealsLost,
            'win_rate' => $winRate.'%',
            // Over the jobs with a price, as the home page averages them.
            'avg_job_value' => $pricedJobs > 0 ? '$'.number_format($workDone / 100 / $pricedJobs, 0) : null,
        ];
    }

    /**
     * The start and end of the period asked for, in business time.
     *
     * @return array{Carbon, Carbon}
     */
    private function periodOf(mixed $period): array
    {
        $now = now(Timezone::BUSINESS);

        [$start, $end] = match ($period) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'last_7_days' => [$now->copy()->subDays(7)->startOfDay(), $now->copy()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'last_week' => [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()],
            'last_30_days' => [$now->copy()->subDays(30)->startOfDay(), $now->copy()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'last_3_months' => [$now->copy()->subMonths(3)->startOfDay(), $now->copy()],
            'last_6_months' => [$now->copy()->subMonths(6)->startOfDay(), $now->copy()],
            'ytd' => [$now->copy()->startOfYear(), $now->copy()],
            'last_year' => [$now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear()],
            'all_time' => [$now->copy()->subYears(10), $now->copy()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };

        return [$start, $end];
    }

    /**
     * The deals won and lost in the period, and the win rate.
     *
     * @return array{int<0, max>, int<0, max>, 0|float}
     */
    private function dealsOf(int $companyId, Carbon $from, Carbon $to): array
    {
        $dealsWon = Deal::where('company_id', $companyId)
            ->where('stage', 'won')
            ->whereBetween('updated_at', [$from, $to])
            ->count();

        $dealsLost = Deal::where('company_id', $companyId)
            ->where('stage', 'lost')
            ->whereBetween('updated_at', [$from, $to])
            ->count();

        $totalDeals = $dealsWon + $dealsLost;
        $winRate = $totalDeals > 0 ? round(($dealsWon / $totalDeals) * 100) : 0;

        return [$dealsWon, $dealsLost, $winRate];
    }
}
