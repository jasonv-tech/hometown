<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\TaskRate;
use App\Models\TaskRateRegion;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * A task priced outside Hometown's region reads its hours and rates from an approved regional row, laid over the base
 * one. Without an approved row the task is not priced there at all: dollars calibrated to Mississippi are not a price
 * in Madrid.
 */
final class RegionalRates
{
    public function supports(string $taskSlug, string $regionCode): bool
    {
        return TaskRateRegion::query()
            ->where('region_code', $regionCode)
            ->where('status', 'approved')
            ->whereHas('taskRate', fn (Builder $q): Builder => $q->where('slug', $taskSlug))
            ->exists();
    }

    /** The base row with the region's values over it, never saved; null when the region has no approved row. */
    public function overlay(TaskRate $rate, string $regionCode): ?TaskRate
    {
        $regional = TaskRateRegion::query()
            ->where('task_rate_id', $rate->id)
            ->where('region_code', $regionCode)
            ->where('status', 'approved')
            ->first();
        if (($regional === null)) {
            return null;
        }

        $local = $rate->replicate();
        $local->id = $rate->id;
        foreach (TaskRateRegion::OVERRIDES as $column) {
            if ($regional->{$column} !== null) {
                $local->{$column} = $regional->{$column};
            }
        }

        return $local;
    }
}
