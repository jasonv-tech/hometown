<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Typed;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Checks an open edition install: the app key, the database and its tables, Redis, the estimator mode and its key,
 * and the demo rates. With --ci it exits 1 on the first failure, for a pipeline.
 */
final class CommunityDoctor extends Command
{
    protected $signature = 'community:doctor {--ci : Exit with 1 when a check fails}';

    protected $description = 'Check that this install of the open edition is ready';

    public function handle(): int
    {
        $checks = $this->checks();

        $failed = 0;
        foreach ($checks as $name => $check) {
            $ok = $this->passes($check);
            $failed += $ok ? 0 : 1;
            $this->line(($ok ? '<info>ok</info>   ' : '<error>fail</error> ').$name);
        }

        if (config('intelligence.estimator') === 'off') {
            $this->line('The estimator is off. To answer /v1/estimates with Hometown\'s engine, ask for API access at https://myhomet.com/developers and set HOMETOWN_ESTIMATOR=remote with HOMETOWN_API_KEY.');
        }

        return $failed > 0 && (bool) $this->option('ci') ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<string, Closure(): bool> */
    private function checks(): array
    {
        return [
            'App key set' => static fn (): bool => is_string(config('app.key')) && config('app.key') !== '',
            'Database reachable' => static fn (): bool => DB::connection()->getPdo() !== null,
            'Tables migrated' => static fn (): bool => Schema::hasTable('users') && Schema::hasTable('task_rates'),
            'Redis reachable' => static fn (): bool => config('cache.default') !== 'redis' || Redis::connection()->ping() !== false,
            'Demo rates seeded' => static fn (): bool => DB::table('task_rates')->whereIn('status', ['seed', 'approved'])->exists(),
            'Estimator ready' => static fn (): bool => config('intelligence.estimator') !== 'remote' || Typed::string(config('services.hometown.api_key')) !== '',
        ];
    }

    /** @param callable(): bool $check */
    private function passes(callable $check): bool
    {
        try {
            return $check();
        } catch (Throwable) {
            return false;
        }
    }
}
