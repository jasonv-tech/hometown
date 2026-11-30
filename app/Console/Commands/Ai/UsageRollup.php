<?php

declare(strict_types=1);

namespace App\Console\Commands\Ai;

use App\Actions\Ai\RollUpAiUsageDayAction;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Adds up yesterday's calls to the model, so the totals survive the purge of
 * the events at 90 days. Scheduled at 00:30 UTC; safe to run again.
 */
final class UsageRollup extends Command
{
    protected $signature = 'ai:usage:rollup {--day= : UTC day to add up, YYYY-MM-DD (defaults to yesterday)}';

    protected $description = 'Add up one day of ai_usage_events into ai_usage_daily';

    public function handle(RollUpAiUsageDayAction $rollUp): int
    {
        $day = ($this->option('day') ?? '') !== ''
            ? CarbonImmutable::parse((string) $this->option('day'))
            : CarbonImmutable::now()->subDay();

        $rows = $rollUp->execute($day);

        $this->info(sprintf('%s: %d row(s) in ai_usage_daily.', $day->toDateString(), $rows));

        return self::SUCCESS;
    }
}
