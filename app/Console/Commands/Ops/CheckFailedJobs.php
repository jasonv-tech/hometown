<?php

declare(strict_types=1);

namespace App\Console\Commands\Ops;

use App\Mail\Ops\FailedJobsAlertMail;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Says when `failed_jobs` grows. Production had 70 rows nobody knew about; a job that fails now reaches a person within
 * fifteen minutes. The first run only records where the table stands, so the failures that were already there are not
 * reported as new. Every 15 minutes.
 */
final class CheckFailedJobs extends Command
{
    private const string LAST_SEEN = 'ops:failed_jobs:last_id';

    protected $signature = 'ops:check-failed-jobs';

    protected $description = 'Alert by mail and the ops log when failed_jobs has new rows';

    public function handle(): int
    {
        $lastId = Typed::int(DB::table('failed_jobs')->max('id'));
        $seen = Cache::get(self::LAST_SEEN);

        if ($seen === null) {
            Cache::forever(self::LAST_SEEN, $lastId);
            $this->info("Baseline recorded at failed_jobs id {$lastId}.");

            return self::SUCCESS;
        }

        $new = DB::table('failed_jobs')->where('id', '>', Typed::int($seen))->orderBy('id')->get(['uuid', 'queue', 'failed_at', 'exception']);
        Cache::forever(self::LAST_SEEN, max($lastId, Typed::int($seen)));

        if ($new->isEmpty()) {
            $this->info('No new failed jobs.');

            return self::SUCCESS;
        }

        $failures = array_values($new->take(20)->map(static fn (object $row): array => [
            'uuid' => Typed::string(data_get($row, 'uuid')),
            'queue' => Typed::string(data_get($row, 'queue')),
            'failed_at' => Typed::string(data_get($row, 'failed_at')),
            'error' => Str::limit(trim(Typed::string(strtok(Typed::string(data_get($row, 'exception')), "\n"))), 240),
        ])->all());
        $total = (int) DB::table('failed_jobs')->count();

        Log::channel('ops')->error('[ops] New failed jobs', ['new' => $new->count(), 'total' => $total, 'failures' => $failures]);

        $to = (string) config('ops.alert_email', '');
        if ($to !== '') {
            Mail::to($to)->send(new FailedJobsAlertMail($new->count(), $total, $failures));
        }

        $this->warn(sprintf('%d new failed job(s); %d in total.', $new->count(), $total));

        return self::SUCCESS;
    }
}
