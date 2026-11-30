<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A new appointment starts in `scheduled` but without `accepted_at`, that window is when the contractor can pass
     * the job to their network or the open referral pool. More in
     * docs/internal/audit/2026_04_20_230000_add_accepted_at_to_appointments_table.md.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            if (! Schema::hasColumn('appointments', 'accepted_at')) {
                $table->timestamp('accepted_at')->nullable()->after('scheduled_at');
            }

            if (! Schema::hasColumn('appointments', 'acceptance_expires_at')) {
                $table->timestamp('acceptance_expires_at')->nullable()->after('accepted_at');
            }
        });

        // Backfill: any existing non-cancelled appointment counts as accepted, so running work is not marked "pending".
        DB::table('appointments')
            ->whereNull('accepted_at')
            ->whereNotIn('status', ['cancelled'])
            ->update(['accepted_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            foreach (['accepted_at', 'acceptance_expires_at'] as $col) {
                if (Schema::hasColumn('appointments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
