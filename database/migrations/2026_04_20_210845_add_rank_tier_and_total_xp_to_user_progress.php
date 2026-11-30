<?php

declare(strict_types=1);

use App\Enums\RankTier;
use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_progress', function (Blueprint $table): void {
            if (! Schema::hasColumn('user_progress', 'total_xp')) {
                $table->unsignedBigInteger('total_xp')->default(0)->after('xp_to_next_level');
            }

            if (! Schema::hasColumn('user_progress', 'rank_tier')) {
                $table->string('rank_tier', 32)->default('initiate')->after('total_xp');
            }
        });

        // Backfill total_xp from the ledger so existing users keep their earned XP
        // and rank_tier reflects where they stand today.
        $rows = DB::table('user_xp_entries')
            ->selectRaw('user_id, SUM(xp_change) as total')
            ->groupBy('user_id')
            ->get();

        foreach ($rows as $row) {
            $total = max(0, Typed::int($row->total));
            $tier = RankTier::fromXp($total)->value;
            DB::table('user_progress')
                ->where('user_id', $row->user_id)
                ->update(['total_xp' => $total, 'rank_tier' => $tier]);
        }
    }

    public function down(): void
    {
        Schema::table('user_progress', function (Blueprint $table): void {
            if (Schema::hasColumn('user_progress', 'rank_tier')) {
                $table->dropColumn('rank_tier');
            }

            if (Schema::hasColumn('user_progress', 'total_xp')) {
                $table->dropColumn('total_xp');
            }
        });
    }
};
