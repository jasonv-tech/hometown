<?php

declare(strict_types=1);

namespace App\Console\Commands\Ops;

use App\Jobs\Ops\FailOnPurposeJob;
use Illuminate\Console\Command;

/**
 * Queues one job that fails, so the next `ops:check-failed-jobs` has
 * something to report: the proof, after a deploy, that an alert reaches a
 * person. Delete its row afterwards with `php artisan queue:forget {uuid}`.
 */
final class FailOnPurpose extends Command
{
    protected $signature = 'ops:fail-on-purpose {--queue=default : Queue to fail on}';

    protected $description = 'Queue a job that fails on purpose, to test the failed-job alert';

    public function handle(): int
    {
        dispatch(new FailOnPurposeJob)->onQueue((string) $this->option('queue'));

        $this->info('Queued. It fails when a worker takes it; ops:check-failed-jobs reports it within 15 minutes.');

        return self::SUCCESS;
    }
}
