<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            // Tracking fields for reminder notifications to prevent duplicate sends
            $table->timestamp('reminder_day_sent_at')->nullable()->after('updated_at');
            $table->timestamp('reminder_hour_sent_at')->nullable()->after('reminder_day_sent_at');
            $table->timestamp('review_reminder_sent_at')->nullable()->after('reminder_hour_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn([
                'reminder_day_sent_at',
                'reminder_hour_sent_at',
                'review_reminder_sent_at',
            ]);
        });
    }
};
