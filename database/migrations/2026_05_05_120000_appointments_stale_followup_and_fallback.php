<?php

declare(strict_types=1);

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the stale-followup machinery to `appointments` AND backfills any appointment whose assigned company has no
 * usable name to the Hometown admin-fallback company so the admin queue stops surfacing rows with empty contractor
 * cells.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            // How many "your appointment passed without confirmation" warnings this row has already emailed
            // (capped at 2, day 3 cancels).
            $table->unsignedTinyInteger('stale_warnings_sent')->default(0)->after('rated_at');
            $table->timestamp('stale_warning_last_at')->nullable()->after('stale_warnings_sent');
            $table->string('cancellation_reason')->nullable()->after('stale_warning_last_at');
        });

        // Backfill: an appointment whose company has no usable name (NULL, empty, or a placeholder cleared by
        // 2026_05_03_180000) moves to the Hometown admin-fallback company, so admin screens render it.
        $fallback = DB::table('companies')->where('is_admin', true)->first();
        if ($fallback === null) {
            Log::warning('[stale-followup] no admin-fallback company found; skipping reassign');

            return;
        }

        $orphans = DB::table('appointments')
            ->join('companies', 'appointments.company_id', '=', 'companies.id')
            ->where(function (Builder $q): void {
                $q->whereNull('companies.name')
                    ->orWhere('companies.name', '=', '')
                    ->orWhere('companies.name', 'like', "%'s Company")
                    ->orWhere('companies.name', '=', 'New Company');
            })
            ->where('companies.is_admin', false)
            ->select('appointments.id', 'appointments.company_id', 'companies.name as company_name')
            ->get();

        if ($orphans->isEmpty()) {
            Log::info('[stale-followup] no orphan appointments to reassign');

            return;
        }

        Log::warning('[stale-followup] reassigning orphan appointments to admin fallback', [
            'count' => $orphans->count(),
            'fallback_company_id' => $fallback->id,
            'sample_ids' => $orphans->pluck('id')->take(20)->all(),
        ]);

        DB::table('appointments')
            ->whereIn('id', $orphans->pluck('id')->all())
            ->update(['company_id' => $fallback->id]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn(['stale_warnings_sent', 'stale_warning_last_at', 'cancellation_reason']);
        });
    }
};
