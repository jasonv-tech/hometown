<?php

declare(strict_types=1);

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Companion to 2026_05_03_162616_normalize_default_company_names. The earlier migration only flipped owners'
 * verification_status; the literal `companies.name` strings ("Francisco's Company", "'s Company", etc.) were left in
 * place. More in docs/internal/audit/2026_05_03_180000_null_placeholder_company_names.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Name becomes nullable so placeholder rows can be cleared; raw SQL when doctrine/dbal is missing.
        try {
            Schema::table('companies', function (Blueprint $table): void {
                $table->string('name')->nullable()->change();
            });
        } catch (Throwable) {
            // Fallback for environments without doctrine/dbal: raw ALTER TABLE.
            DB::statement('ALTER TABLE companies MODIFY COLUMN name VARCHAR(255) NULL');
        }

        $rows = DB::table('companies')
            ->select('id', 'name', 'owner_id')
            ->where(function (Builder $q): void {
                $q->where('name', 'like', "%'s Company")
                    ->orWhere('name', '=', 'New Company')
                    ->orWhere('name', '=', '');
            })
            ->get();

        if ($rows->isEmpty()) {
            Log::info('[Phase9 names-null] no placeholder names to clear');

            return;
        }

        Log::warning('[Phase9 names-null] nulling placeholder company names', [
            'count' => $rows->count(),
            'company_ids' => $rows->pluck('id')->all(),
        ]);

        DB::table('companies')
            ->whereIn('id', $rows->pluck('id')->all())
            ->update(['name' => null]);

        cache()->forget('companies_verified_v3');
        cache()->forget('companies_verified_v4');
    }

    public function down(): void
    {
        // No rollback, restoring "X's Company" would re-introduce the bug.
    }
};
