<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_xp_entries') || ! Schema::hasTable('user_xp_ledger')) {
            return;
        }

        // Only migrate rows that aren't already present (by a simple checksum)
        $legacyRows = DB::table('user_xp_ledger')->get();

        foreach ($legacyRows as $row) {
            $exists = DB::table('user_xp_entries')
                ->where('user_id', $row->user_id)
                ->where('xp_change', $row->xp_change)
                ->where('source_id', $row->source_id)
                ->where('source', $row->source_type)
                ->where('created_at', $row->created_at)
                ->exists();

            if (! $exists) {
                DB::table('user_xp_entries')->insert([
                    'user_id' => $row->user_id,
                    'xp_change' => $row->xp_change,
                    'source' => $row->source_type,
                    'source_id' => $row->source_id,
                    'description' => $row->note,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        // No-op rollback: migrated XP rows stay
    }
};
