<?php

declare(strict_types=1);

namespace App\Console\Commands\Ops;

use App\Support\Ops\FpmSize as Formula;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Proposes pm.max_children for the three pools from what the host has now (docs/runbooks/fpm.md). Reads the RAM, the
 * InnoDB buffer pool, Redis's maxmemory and the average RSS of the running PHP-FPM processes; any of them can be given
 * instead, which is how it runs anywhere but the host.
 */
final class FpmSize extends Command
{
    protected $signature = 'ops:fpm-size
        {--ram-mb= : Total RAM in MB (default: /proc/meminfo)}
        {--innodb-mb= : InnoDB buffer pool in MB (default: asked to the database)}
        {--redis-mb= : Redis maxmemory in MB (default: asked to Redis)}
        {--rss-mb= : Average RSS of one PHP-FPM process in MB (default: ps)}';

    protected $description = 'Propose pm.max_children for the www, wf-api and wf-staging pools';

    public function handle(): int
    {
        $ram = $this->option('ram-mb') ?? $this->ramFromHost();
        $innodb = $this->option('innodb-mb') ?? $this->innodbFromDatabase();
        $redis = $this->option('redis-mb') ?? $this->redisFromServer();
        $rss = $this->option('rss-mb') ?? $this->rssFromProcesses();

        foreach (['ram-mb' => $ram, 'innodb-mb' => $innodb, 'redis-mb' => $redis, 'rss-mb' => $rss] as $name => $value) {
            if ($value === null) {
                $this->error("Could not read {$name} here; pass --{$name}.");

                return self::FAILURE;
            }
        }

        $children = Formula::children((int) $ram, (int) $innodb, (int) $redis, (float) $rss);

        $this->table(['RAM MB', 'InnoDB MB', 'Redis MB', 'RSS MB', 'total'], [[$ram, $innodb, $redis, round((float) $rss, 1), $children['total']]]);
        $this->line("www:        pm.max_children = {$children['www']}");
        $this->line("wf-api:     pm.max_children = {$children['api']}");
        $this->line("wf-staging: pm.max_children = {$children['staging']}");

        return self::SUCCESS;
    }

    private function ramFromHost(): ?int
    {
        $meminfo = @file_get_contents('/proc/meminfo');

        return is_string($meminfo) && (preg_match('/^MemTotal:\s+(\d+) kB/m', $meminfo, $m) === 1) ? intdiv((int) $m[1], 1024) : null;
    }

    private function innodbFromDatabase(): ?int
    {
        try {
            $bytes = data_get(DB::selectOne('SELECT @@innodb_buffer_pool_size AS size'), 'size');

            return $bytes === null ? null : intdiv(Typed::int($bytes), 1024 * 1024);
        } catch (Throwable) {
            return null;
        }
    }

    private function redisFromServer(): ?int
    {
        try {
            $bytes = Typed::int(data_get(Redis::command('config', ['GET', 'maxmemory']), 'maxmemory'));

            return $bytes > 0 ? intdiv($bytes, 1024 * 1024) : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function rssFromProcesses(): ?float
    {
        $process = new Process(['ps', '-o', 'rss=', '-C', 'php-fpm8.4']);
        $process->run();

        $rss = array_filter(array_map(intval(...), str(trim($process->getOutput()))->split('/\s+/')->all()), static fn (int $kb): bool => $kb > 0);

        return $rss === [] ? null : array_sum($rss) / count($rss) / 1024;
    }
}
