<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Overnight do-not-disturb, stored per user so the SERVER can honour it. The app's own quiet-hours preference never
 * left the device, and Android draws a notification-payload push without consulting Dart at all, so nothing was
 * actually stopping a 3am alert. More in docs/internal/audit/2026_08_07_000001_add_quiet_hours_to_users_table.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('quiet_hours_enabled')->default(true)->after('timezone');
            // Minutes from local midnight, so a window is comparable with plain
            // integer maths and never trips over DST the way a TIME column can.
            $table->unsignedSmallInteger('quiet_start')->default(21 * 60)->after('quiet_hours_enabled');
            $table->unsignedSmallInteger('quiet_end')->default(8 * 60)->after('quiet_start');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['quiet_hours_enabled', 'quiet_start', 'quiet_end']);
        });
    }
};
