<?php

declare(strict_types=1);

namespace App\Console\Commands\Ai;

use App\Actions\Ai\RollUpAiUsageDayAction;
use App\Models\AiUsageDaily;
use App\Models\AiUsageEvent;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Deletes the calls older than `--days`. A day that was never added up (the
 * scheduler was down that night) is added up first, so its totals stay.
 * Deletes in batches to keep each lock short on a table written by every chat.
 */
final class UsagePurge extends Command
{
    /** E2 calibrates on a week of calls and the reconciliation needs the month. */
    private const int MINIMUM_DAYS = 30;

    private const int BATCH = 5_000;

    protected $signature = 'ai:usage:purge {--days=90 : Keep this many days of events}';

    protected $description = 'Delete ai_usage_events older than --days, after adding up any day not yet in ai_usage_daily';

    public function handle(RollUpAiUsageDayAction $rollUp): int
    {
        $days = (int) $this->option('days');
        if ($days < self::MINIMUM_DAYS) {
            $this->error(sprintf('Refusing to keep fewer than %d days of events.', self::MINIMUM_DAYS));

            return self::FAILURE;
        }

        $cutoff = CarbonImmutable::now()->subDays($days)->startOfDay();

        $old = DB::table('ai_usage_events')
            ->where('occurred_at', '<', $cutoff)
            ->selectRaw('DATE(occurred_at) as day')
            ->distinct()
            ->pluck('day');

        foreach ($old as $day) {
            if (! AiUsageDaily::whereDate('day', Typed::string($day))->exists()) {
                $rollUp->execute(CarbonImmutable::parse(Typed::string($day)));
            }
        }

        $deleted = 0;
        do {
            $batch = Typed::int(AiUsageEvent::where('occurred_at', '<', $cutoff)->limit(self::BATCH)->delete());
            $deleted += $batch;
        } while ($batch === self::BATCH);

        $this->info(sprintf('Deleted %d event(s) before %s.', $deleted, $cutoff->toDateString()));

        return self::SUCCESS;
    }
}
