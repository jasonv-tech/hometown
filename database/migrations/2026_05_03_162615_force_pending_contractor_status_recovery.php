<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Recovery migration for the "Kyle Cloyd" auto-approval incident. More in
 * docs/internal/audit/2026_05_03_162615_force_pending_contractor_status_recovery.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Find contractors who claim to be approved/verified but have no
        // evidence of an actual admin review.
        $bypassed = DB::table('users')
            ->where('is_contractor', true)
            ->where(function (Builder $q): void {
                $q->where('contractor_status', 'approved')
                    ->orWhere('contractor_verification_status', 'verified');
            })
            ->whereNull('verification_reviewed_at')
            ->whereNotIn('id', function (Builder $q): void {
                $q->select('user_id')
                    ->from('contractor_verification_documents')
                    ->whereNotNull('reviewed_by');
            })
            ->pluck('id')
            ->all();

        if (! Typed::given($bypassed)) {
            Log::info('[Phase9 recovery] no contractors needed status reset');

            return;
        }

        Log::warning('[Phase9 recovery] resetting contractors that bypassed admin review', [
            'user_ids' => $bypassed,
            'count' => count($bypassed),
        ]);

        DB::table('users')
            ->whereIn('id', $bypassed)
            ->update([
                'contractor_status' => 'pending',
                'contractor_verification_status' => 'unverified',
                'contractor_reviewed_at' => null,
                'contractor_reviewed_by' => null,
                'verification_reviewed_at' => null,
                'verification_reviewed_by' => null,
            ]);

        // Bust the matching cache so the now-pending pros disappear from
        // /portal/chat search immediately rather than waiting for TTL.
        cache()->forget('companies_verified_v3');
        cache()->forget('companies_verified_v4');
    }

    public function down(): void
    {
        // Intentionally no rollback, restoring fake-approved state would re-create the bug. Re-running `up()` is safe
        // (idempotent).
    }
};
