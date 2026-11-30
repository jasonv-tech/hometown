<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array SKIP_TABLES = [
        'seo_pages', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches',
        'failed_jobs', 'us_locations', 'password_reset_tokens',
        'personal_access_tokens', 'migrations',
    ];

    private const array BULK_TABLES = ['chat_messages', 'chat_threads'];

    public function up(): void
    {
        $this->shift('America/Chicago', 'UTC', true);
    }

    public function down(): void
    {
        $this->shift('UTC', 'America/Chicago', false);
    }

    private function shift(string $from, string $to, bool $toUtc): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $byTable = [];
        foreach (DB::select(
            "SELECT table_name t, column_name c FROM information_schema.columns
             WHERE table_schema = ? AND data_type IN ('datetime', 'timestamp')",
            [DB::getDatabaseName()]
        ) as $col) {
            $table = Typed::string(data_get($col, 't'));
            if (! in_array($table, self::SKIP_TABLES, true)) {
                $byTable[$table][] = Typed::string(data_get($col, 'c'));
            }
        }

        foreach ($byTable as $table => $cols) {
            if (in_array($table, self::BULK_TABLES, true)) {
                $this->bulkSql($table, $cols, $toUtc);
            } else {
                $this->rowByRow($table, $cols, $from, $to);
            }
        }
    }

    /** @param  list<string>  $cols */
    private function rowByRow(string $table, array $cols, string $from, string $to): void
    {
        if (! in_array('id', $this->tableColumns($table), true)) {
            return;
        }

        DB::table($table)->orderBy('id')->chunkById(1000, function (Collection $rows) use ($table, $cols, $from, $to): void {
            foreach ($rows as $row) {
                $updates = $this->shifted($row, $cols, $from, $to);
                if ($updates !== []) {
                    DB::table($table)->where('id', data_get($row, 'id'))->update($updates);
                }
            }
        });
    }

    /** @param  list<string>  $cols */
    private function bulkSql(string $table, array $cols, bool $toUtc): void
    {
        $summer = '-05:00';
        $winter = '-06:00';
        foreach ($cols as $col) {
            $q = "`$col`";
            if ($toUtc) {
                $probe = $q;
                DB::statement(
                    "UPDATE `$table` SET $q = CASE
                       WHEN MONTH($probe) > 3 AND MONTH($probe) < 11
                         THEN CONVERT_TZ($q, '$summer', '+00:00')
                       ELSE CONVERT_TZ($q, '$winter', '+00:00')
                     END
                     WHERE $q IS NOT NULL"
                );
            } else {
                $probe = "CONVERT_TZ($q, '+00:00', '$summer')";
                DB::statement(
                    "UPDATE `$table` SET $q = CASE
                       WHEN MONTH($probe) > 3 AND MONTH($probe) < 11
                         THEN CONVERT_TZ($q, '+00:00', '$summer')
                       ELSE CONVERT_TZ($q, '+00:00', '$winter')
                     END
                     WHERE $q IS NOT NULL"
                );
            }
        }
    }

    /** @return list<mixed> */
    private function tableColumns(string $table): array
    {
        return array_values(array_column(DB::select(
            'SELECT column_name c FROM information_schema.columns
             WHERE table_schema = ? AND table_name = ?',
            [DB::getDatabaseName(), $table]
        ), 'c'));
    }

    /**
     * A row's times moved from one zone to the other; an empty or zero date stays as it is.
     *
     * @param  list<string>  $cols
     * @return array<string, string>
     */
    private function shifted(object $row, array $cols, string $from, string $to): array
    {
        $updates = [];
        foreach ($cols as $col) {
            $val = Typed::stringOrNull(data_get($row, $col));
            if ($val !== null && ! str_starts_with($val, '0000')) {
                $updates[$col] = Date::parse($val, $from)->setTimezone($to)->format('Y-m-d H:i:s');
            }
        }

        return $updates;
    }
};
