<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite cannot drop a column that owns an index in one ALTER TABLE, and a later migration re-adds the column,
        // so on sqlite the drop is skipped to keep the test migration chain.
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('status');
        });

        Schema::table('appointment_histories', function (Blueprint $table): void {
            $table->dropColumn('status');
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('status');
        });

        Schema::table('appointment_histories', function (Blueprint $table): void {
            $table->dropColumn('status');
        });
    }
};
