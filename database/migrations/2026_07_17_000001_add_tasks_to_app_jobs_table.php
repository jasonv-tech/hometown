<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A job's punch list: a flat array of check-off tasks, each with a stable id, title, done flag, optional room/section
 * and optional photo. More in docs/internal/audit/2026_07_17_000001_add_tasks_to_app_jobs_table.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_jobs', function (Blueprint $table): void {
            $table->json('tasks')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('app_jobs', function (Blueprint $table): void {
            $table->dropColumn('tasks');
        });
    }
};
