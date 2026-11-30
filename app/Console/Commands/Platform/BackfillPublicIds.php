<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Gives the existing rows of the Business API's tables their public id, a thousand at a time, safely again. */
final class BackfillPublicIds extends Command
{
    private const array TABLES = [
        'app_customers' => 'cus_', 'app_jobs' => 'job_', 'app_estimates' => 'cest_', 'app_invoices' => 'inv_',
        'app_receipts' => 'rcp_', 'app_mileage_logs' => 'mil_', 'appointments' => 'apt_', 'chat_threads' => 'thr_',
        'chat_messages' => 'msg_', 'feed_posts' => 'post_', 'contractor_connections' => 'con_', 'job_referrals' => 'ref_',
    ];

    protected $signature = 'platform:backfill-public-ids {--table= : One table only}';

    protected $description = 'Give existing rows of the Business API tables their public id';

    public function handle(): int
    {
        $only = $this->option('table');
        foreach (self::TABLES as $table => $prefix) {
            if (is_string($only) && $only !== $table) {
                continue;
            }

            $done = 0;
            do {
                $ids = DB::table($table)->whereNull('public_id')->orderBy('id')->limit(1000)->pluck('id');
                foreach ($ids as $id) {
                    DB::table($table)->where('id', $id)->whereNull('public_id')->update(['public_id' => $prefix.Str::ulid()]);
                }

                $done += $ids->count();
            } while ($ids->count() === 1000);

            $this->line("{$table}: {$done}");
        }

        return self::SUCCESS;
    }
}
