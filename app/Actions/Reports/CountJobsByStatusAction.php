<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Support\Typed;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/** The jobs in the window by where they stand; a confirmed job whose hour has passed counts as one to close, as the calendar calls it. */
final readonly class CountJobsByStatusAction
{
    /** @return array<string, int> */
    public function execute(int $companyId, DateTimeInterface $from, DateTimeInterface $to): array
    {
        $rows = DB::table('appointments')
            ->selectRaw("CASE WHEN status IN ('scheduled', 'rescheduled') AND scheduled_at < ? THEN 'past_due' ELSE status END as state, COUNT(*) as total", [now()])
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->whereBetween('scheduled_at', [$from, $to])
            // By the alias: MariaDB does not match a repeated expression to the select.
            ->groupBy('state')
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[Typed::string($r->state)] = Typed::int($r->total);
        }

        return $out;
    }
}
