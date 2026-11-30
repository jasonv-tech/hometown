<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give appointments a string status. More in
     * docs/internal/audit/2025_10_14_200458_alter_appointments_change_status_to_string.md.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('appointments', 'status')) {
            Schema::table('appointments', function (Blueprint $table): void {
                // The enum this replaced carried an index; re-add it here,
                // because the drop took the index with it.
                $table->string('status', 50)->default('pending')->index();
            });

            return;
        }

        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('status', 50)->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->tinyInteger('status')->default(0)->change();
        });
    }
};
