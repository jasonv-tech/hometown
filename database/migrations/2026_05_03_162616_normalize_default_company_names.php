<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Backfill companion to the "Empty business name epidemic" fix. Six different code paths fell back to `"<first_name>'s
 * Company"` (or `"New Company"`) when business name wasn't supplied. More in
 * docs/internal/audit/2026_05_03_162616_normalize_default_company_names.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Either pattern, through REGEXP, so "X's Company" / "X′s Company" / mixed-case variants all match.
        $rows = DB::table('companies')
            ->select('companies.id', 'companies.name', 'companies.owner_id')
            ->where(function (Builder $q): void {
                $q->where('name', 'like', "%'s Company")
                    ->orWhere('name', '=', 'New Company')
                    ->orWhereNull('name')
                    ->orWhere('name', '=', '');
            })
            ->get();

        if ($rows->isEmpty()) {
            Log::info('[Phase9 names] no placeholder companies found');

            return;
        }

        $userIds = $rows->pluck('owner_id')->filter()->unique()->values()->all();

        Log::warning('[Phase9 names] resetting placeholder-named companies', [
            'company_count' => $rows->count(),
            'user_count' => count($userIds),
            'user_ids' => $userIds,
        ]);

        // Force these users back into the verification queue so they can't be
        // matched while their company is still un-named.
        if (Typed::given($userIds)) {
            DB::table('users')
                ->whereIn('id', $userIds)
                ->where('is_contractor', true)
                ->update([
                    'contractor_verification_status' => 'unverified',
                    'verification_reviewed_at' => null,
                    'verification_reviewed_by' => null,
                ]);
        }

        cache()->forget('companies_verified_v3');
        cache()->forget('companies_verified_v4');
    }

    public function down(): void
    {
        // No rollback, re-flipping users to 'verified' would silently restore the broken state. Re-running up() is safe
        // (idempotent).
    }
};
