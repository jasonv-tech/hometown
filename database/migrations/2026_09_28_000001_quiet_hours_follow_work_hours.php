<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quiet hours that follow the pro's working hours: from an hour after their day ends to an hour before it starts. More
 * in docs/internal/audit/2026_09_28_000001_quiet_hours_follow_work_hours.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('quiet_follows_hours')->default(true)->after('quiet_end');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('quiet_follows_hours');
        });
    }
};
