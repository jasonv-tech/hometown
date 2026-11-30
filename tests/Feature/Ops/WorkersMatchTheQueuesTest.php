<?php

declare(strict_types=1);

namespace Tests\Feature\Ops;

use App\Support\Typed;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * A job sent to a queue no worker reads waits forever, and a worker whose --timeout outlives its connection's
 * retry_after lets a second worker run the same job. More in docs/internal/audit/WorkersMatchTheQueuesTest.md.
 */
final class WorkersMatchTheQueuesTest extends TestCase
{
    public function test_every_queue_the_code_dispatches_to_has_a_production_worker(): void
    {
        $read = collect($this->workers())
            ->reject(fn (array $w): bool => $w['program'] === 'wf-staging')
            ->flatMap(fn (array $w): array => $w['queues'])
            ->unique()
            ->all();

        $orphans = array_values(array_diff($this->queuesTheCodeUses(), $read));

        $this->assertSame([], $orphans, 'queues with no worker in deploy/supervisor/');
        if (is_dir(base_path('packages/hometown/intelligence/src'))) {
            $this->assertContains('research', $this->queuesTheCodeUses(), 'research has its own queue');
        }
    }

    public function test_no_worker_outlives_the_retry_after_of_its_connection(): void
    {
        $workers = $this->workers();
        $this->assertNotEmpty($workers);

        foreach ($workers as $worker) {
            $retryAfter = config("queue.connections.{$worker['connection']}.retry_after");
            $this->assertNotNull($retryAfter, "{$worker['program']} reads a connection that does not exist");
            $this->assertLessThan(Typed::int($retryAfter), $worker['timeout'], "{$worker['program']}: --timeout {$worker['timeout']} >= retry_after ".Typed::string($retryAfter));
        }
    }

    /**
     * @return list<array{program: string, connection: string, queues: list<string>, timeout: int}>
     */
    private function workers(): array
    {
        $files = glob(base_path('deploy/supervisor/*.conf'));
        $conf = implode("\n", array_map(file_get_contents(...), $files === false ? [] : $files));
        preg_match_all('/^\[program:([a-z-]+)\]\s*\ncommand=(.+)$/m', $conf, $matches, PREG_SET_ORDER);

        $workers = [];
        foreach ($matches as [, $program, $command]) {
            if ((preg_match('/queue:work (\S+) --queue=(\S+).*--timeout=(\d+)/', $command, $m) !== 1)) {
                continue;
            }

            $workers[] = ['program' => $program, 'connection' => $m[1], 'queues' => explode(',', $m[2]), 'timeout' => (int) $m[3]];
        }

        return $workers;
    }

    /** @return list<string> */
    private function queuesTheCodeUses(): array
    {
        $queues = ['default'];
        foreach ((new Finder)->files()->in(array_filter([base_path('app'), base_path('packages/hometown/intelligence/src')], is_dir(...)))->name('*.php') as $file) {
            $code = $file->getContents();
            preg_match_all("/onQueue\\(\\s*'([a-z_-]+)'/", $code, $literal);
            preg_match_all("/onQueue\\(\\s*config\\(\\s*'([^']+)'/", $code, $configured);
            $queues = [...$queues, ...$literal[1], ...array_map(fn (string $key): string => Typed::string(config($key)), $configured[1])];
        }

        return array_values(array_unique($queues));
    }
}
