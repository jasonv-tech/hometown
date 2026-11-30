<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_availabilities', function (Blueprint $table): void {
            if (! Schema::hasColumn('provider_availabilities', 'work_days')) {
                $table->json('work_days')->nullable()->after('slots');
            }

            if (! Schema::hasColumn('provider_availabilities', 'vacation_days')) {
                $table->json('vacation_days')->nullable()->after('work_days');
            }
        });

        // Re-shape the unique index from (company_id, listing_id, date) to (company_id, date). MySQL/MariaDB checks
        // INFORMATION_SCHEMA; sqlite has no conflicting index from earlier migrations, so it swaps directly.
        if (DB::connection()->getDriverName() === 'mysql') {
            $this->swapTheIndexOnMysql();

            return;
        }

        try {
            $this->addTheNewIndex();
        } catch (Throwable) {
            // index already exists on sqlite, safe to ignore
        }
    }

    public function down(): void
    {
        Schema::table('provider_availabilities', function (Blueprint $table): void {
            if (Schema::hasColumn('provider_availabilities', 'work_days')) {
                $table->dropColumn('work_days');
            }

            if (Schema::hasColumn('provider_availabilities', 'vacation_days')) {
                $table->dropColumn('vacation_days');
            }

            try {
                $table->dropUnique('provider_availabilities_company_id_date_unique');
            } catch (Exception) {
                // ignorar si no existe
            }

            $table->unique(
                ['company_id', 'listing_id', 'date'],
                'provider_availabilities_company_id_listing_id_date_unique'
            );
        });
    }

    private function swapTheIndexOnMysql(): void
    {
        if ($this->hasIndex('provider_availabilities_company_id_listing_id_date_unique')) {
            DB::statement('ALTER TABLE provider_availabilities DROP INDEX provider_availabilities_company_id_listing_id_date_unique');
        }

        if (! $this->hasIndex('provider_availabilities_company_id_date_unique')) {
            $this->addTheNewIndex();
        }
    }

    private function addTheNewIndex(): void
    {
        Schema::table('provider_availabilities', function (Blueprint $table): void {
            $table->unique(['company_id', 'date'], 'provider_availabilities_company_id_date_unique');
        });
    }

    private function hasIndex(string $name): bool
    {
        $found = DB::selectOne("
            SELECT COUNT(1) as c FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'provider_availabilities'
              AND INDEX_NAME = ?
        ", [$name]);

        return Typed::int(data_get($found, 'c')) > 0;
    }
};
