<?php

declare(strict_types=1);

use App\Support\Timezone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The users.timezone column defaulted to America/Mexico_City, which is wrong for a Mississippi home-services product
 * and now matters: quiet hours are evaluated in the user's own zone, so a stale default silences the wrong hour. More
 * in docs/internal/audit/2026_08_07_000002_default_users_timezone_to_business.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->setDefault(Timezone::DEFAULT);
    }

    public function down(): void
    {
        $this->setDefault('America/Mexico_City');
    }

    /**
     * MODIFY COLUMN is MySQL/MariaDB syntax. The test suite runs on SQLite,
     * where a column default can only change by rebuilding the table - not
     * worth it for a default no test asserts.
     */
    private function setDefault(string $timezone): void
    {
        if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY timezone VARCHAR(64) NOT NULL DEFAULT '{$timezone}'");
    }
};
