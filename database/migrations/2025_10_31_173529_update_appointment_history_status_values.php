<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give appointment history a string status. Same two-shaped arrival as...change_status_to_string on appointments:
     * 2025_10_12_053247 drops this column everywhere but sqlite and nothing puts it back, so change() has nothing to
     * change on a chain run from scratch against MySQL or MariaDB.
     */
    public function up(): void
    {
        if (Schema::hasColumn('appointment_histories', 'status')) {
            Schema::table('appointment_histories', function (Blueprint $table): void {
                $table->string('status', 50)->default('scheduled')->change();
            });

            return;
        }

        // Shaped to match production, which was read directly rather than guessed: varchar(50) with its own index on
        // status. More in docs/internal/audit/2025_10_31_173529_update_appointment_history_status_values.md.
        Schema::table('appointment_histories', function (Blueprint $table): void {
            $table->string('status', 50)->default('scheduled')->index();
        });
    }

    public function down(): void {}
};
