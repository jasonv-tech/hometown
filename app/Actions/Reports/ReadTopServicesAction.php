<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Support\Typed;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/** The services that brought the most money in the window, by what was booked. */
final readonly class ReadTopServicesAction
{
    /** @return list<array{title: string, count: int, revenue: float}> */
    public function execute(int $companyId, DateTimeInterface $from, DateTimeInterface $to, int $limit = 5): array
    {
        // By what was booked, as the panel counts them: Homie's jobs have no listing. The name is
        // worked out in a subquery first: MariaDB groups by a column, never by an expression over two tables.
        $jobs = DB::table('appointments')
            ->leftJoin('listings', 'appointments.listing_id', '=', 'listings.id')
            ->selectRaw("COALESCE(NULLIF(appointments.service_title, ''), listings.title, 'Untitled service') as title, appointments.price")
            ->whereNull('appointments.deleted_at')
            ->where('appointments.company_id', $companyId)
            ->where('appointments.status', 'completed')
            ->whereBetween('appointments.scheduled_at', [$from, $to]);
        $rows = DB::query()->fromSub($jobs, 'jobs')
            ->selectRaw('title, COUNT(*) as total, SUM(price) as revenue')
            ->groupBy('title')
            // The most work done first, as Reports list them: the rest goes under "Other services".
            ->orderByDesc('revenue')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        return array_values($rows->map(static fn (object $r): array => [
            'title' => Typed::string(data_get($r, 'title')),
            'count' => Typed::int(data_get($r, 'total')),
            'revenue' => Typed::float(data_get($r, 'revenue') ?? 0),
        ])->all());
    }
}
