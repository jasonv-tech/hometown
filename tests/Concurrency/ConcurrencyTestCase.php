<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Support\Typed;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\TestCase;
use Throwable;

/**
 * A base for tests that need two callers at once, on a real database. More in
 * docs/internal/audit/ConcurrencyTestCase.md.
 */
abstract class ConcurrencyTestCase extends TestCase
{
    use DetectsConcurrencyErrors;

    /** The second party. Same database, its own socket, its own transaction. */
    protected const string OTHER = 'mariadb_second';

    /**
     * Running 207 migrations takes about 40 seconds, paid once per process rather than once per test.
     */
    private static bool $migrated = false;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->markTestSkipped(
                'The concurrency suite needs a real database. Run it with '
                .'--configuration=phpunit.mariadb.xml'
            );
        }

        if (! self::$migrated) {
            $this->command('migrate:fresh', ['--force' => true]);
            self::$migrated = true;
        }

        $this->truncateEverything();

        // Both connections. The default is 50 seconds, which turns "this lock was never taken" into a test that hangs
        // for most of a minute before telling you anything. Three seconds is far longer than any of these transactions
        // legitimately needs.
        foreach ([null, self::OTHER] as $name) {
            DB::connection($name)->statement('SET SESSION innodb_lock_wait_timeout = 3');
        }
    }

    #[Override]
    protected function tearDown(): void
    {
        // Purged rather than just rolled back: a deadlock or a lock timeout can
        // leave the second connection mid-transaction, and the next test would
        // inherit it.
        DB::purge(self::OTHER);

        parent::tearDown();
    }

    /**
     * Run the SAME operation twice at once, on two connections, and report whether the second one had to wait. Both
     * sides running identical code is the whole point, and it was learned the hard way. More in
     * docs/internal/audit/ConcurrencyTestCase.md.
     */
    /** @param  callable(): mixed  $work */
    protected function bothCannotProceed(callable $work): bool
    {
        $other = DB::connection(self::OTHER);
        $default = Typed::string(config('database.default'));

        $other->beginTransaction();

        try {
            // Point the app at the second connection so $work runs inside the
            // transaction opened above rather than beside it. Eloquent resolves
            // its connection per query, so this is enough.
            DB::setDefaultConnection(self::OTHER);
            $work();
            DB::setDefaultConnection($default);

            try {
                DB::transaction(fn () => $work());

                return false;
            } catch (Throwable $e) {
                // 1205 lock wait timeout, 1213 deadlock. Either one means InnoDB made the second caller wait on the
                // first, which is the behaviour under test. More in docs/internal/audit/ConcurrencyTestCase.md.
                if ($this->causedByConcurrencyError($e)) {
                    return true;
                }

                throw $e;
            }
        } finally {
            DB::setDefaultConnection($default);
            $other->rollBack();
        }
    }

    /**
     * Empty every table except the migration ledger. Faster than migrate:fresh by three orders of magnitude, and the
     * foreign key checks have to come off because there is no dependency order that satisfies a graph with cycles in
     * it.
     */
    private function truncateEverything(): void
    {
        $database = DB::connection()->getDatabaseName();

        $tables = collect(DB::select(
            'SELECT TABLE_NAME AS name FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?',
            [$database, 'BASE TABLE']
        ))->pluck('name')->map(Typed::string(...))->reject(fn (string $t): bool => $t === 'migrations');

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($tables as $table) {
            DB::statement("TRUNCATE TABLE `{$table}`");
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }
}
