<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Support\Timezone;
use App\Support\Typed;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/** The booked price of the jobs finished each day, by the day where the business is: an evening job is not the next day's. */
final readonly class ReadRevenueSeriesAction
{
    /** @return list<array{date: string, total: float, jobs: int, unpriced: int}> */
    public function execute(int $companyId, DateTimeInterface $from, DateTimeInterface $to): array
    {
        // Raw queries skip the model's soft delete: a deleted job is left out by hand.
        $byDay = DB::table('appointments')
            ->select(['scheduled_at', 'price'])
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereBetween('scheduled_at', [$from, $to])
            ->get()
            ->groupBy(static fn (object $row): string => Date::parse(Typed::string(data_get($row, 'scheduled_at')), 'UTC')->setTimezone(Timezone::BUSINESS)->toDateString());

        // Every day of the period, where the business is, at zero when nothing was done: a chart of only
        // the days with work drew a line across the empty ones.
        $days = [];
        $last = Date::instance($to)->setTimezone(Timezone::BUSINESS)->toDateString();
        for ($day = Date::instance($from)->setTimezone(Timezone::BUSINESS)->startOfDay(); $day->toDateString() <= $last; $day->addDay()) {
            $rows = $byDay->get($day->toDateString(), collect());
            $days[] = [
                'date' => $day->toDateString(),
                'total' => Typed::float($rows->sum('price')),
                'jobs' => $rows->count(),
                // Finished with no price yet: counted in the jobs, not in the money.
                'unpriced' => $rows->filter(static fn (mixed $row): bool => Typed::float(data_get($row, 'price')) <= 0)->count(),
            ];
        }

        return $days;
    }
}
