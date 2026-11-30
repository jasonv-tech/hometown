<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Models\Review;
use App\Support\Timezone;
use App\Support\Typed;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/** The average stars of each day's reviews, by the day where the business is. */
final readonly class ReadRatingTrendAction
{
    /** @return list<array{date: string, avg: float, count: int}> */
    public function execute(int $companyId, DateTimeInterface $from, DateTimeInterface $to): array
    {
        // By the day where the business is, as Reviews shows them: an evening review is not the next day's.
        return array_values(DB::table('reviews')
            ->select(['reviews.created_at', 'reviews.stars'])
            ->where('reviews.reviewable_id', $companyId)
            ->whereIn('reviews.reviewable_type', Review::companyTypes())
            ->whereBetween('reviews.created_at', [$from, $to])
            ->oldest('reviews.created_at')
            ->get()
            ->groupBy(static fn (object $row): string => Date::parse(Typed::string(data_get($row, 'created_at')), 'UTC')->setTimezone(Timezone::BUSINESS)->toDateString())
            ->map(static fn (Collection $rows, string $date): array => ['date' => $date, 'avg' => round(Typed::float($rows->avg('stars')), 2), 'count' => $rows->count()])
            ->all());
    }
}
