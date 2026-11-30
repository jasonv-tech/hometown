<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The indexes the AI's lookups lean on, by table. */
    private const array INDEXES = [
        'listings' => [['company_id', 'deleted_at'], ['title']],
        'listing_packages' => [['listing_id', 'order']],
        'companies' => [['zipcode', 'service_radius_km'], ['is_admin']],
        'provider_availabilities' => [['company_id', 'is_active'], ['date']],
        'appointments' => [['company_id', 'scheduled_at'], ['listing_id', 'scheduled_at'], ['time_estimate_minutes']],
        'chat_messages' => [['thread_id', 'created_at']],
        'chat_threads' => [['is_ai_chat'], ['appointment_id']],
    ];

    /**
     * MySQL is asked which indexes exist (`SHOW INDEX`); SQLite, in the tests, has none of them yet, so each is
     * created and one already there is left alone.
     */
    public function up(): void
    {
        $mysql = DB::connection()->getDriverName() === 'mysql';
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $columns) {
                $mysql ? self::addMissing($table, $columns) : self::tryToAdd($table, $columns);
            }
        }
    }

    public function down(): void
    {
        // intentionally empty
    }

    /** @param  list<string>  $columns */
    private static function addMissing(string $table, array $columns): void
    {
        $name = $table.'_'.implode('_', $columns).'_index';
        if (DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$name]) === []) {
            Schema::table($table, static function (Blueprint $t) use ($columns): void {
                $t->index($columns);
            });
        }
    }

    /** @param  list<string>  $columns */
    private static function tryToAdd(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        try {
            Schema::table($table, static function (Blueprint $t) use ($columns): void {
                $t->index($columns);
            });
        } catch (Throwable) {
            // The index is already there.
        }
    }
};
