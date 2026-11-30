<?php

declare(strict_types=1);

namespace App\Jobs\Ops;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use RuntimeException;

/**
 * Fails on purpose, once, so the failed-job alert can be tested end to end
 * after a deploy (`php artisan ops:fail-on-purpose`).
 */
final class FailOnPurposeJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public function handle(): never
    {
        throw new RuntimeException('ops:fail-on-purpose: this job fails on purpose to test the alert.');
    }
}
