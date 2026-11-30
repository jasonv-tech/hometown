<?php

declare(strict_types=1);

use App\Models\ChatThread;
use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Backfill sms_contractor_user_id for live SMS threads that lost it
        //    (so they stop being invisible in the contractor's inbox). The
        //    business number is the second half of session_id sms:{from}|{to}.
        $threads = DB::table('chat_threads')
            ->where('origin_type', 'sms')
            ->whereNull('deleted_at')
            ->whereNotNull('session_id')
            ->get(['id', 'session_id']);

        foreach ($threads as $t) {
            $owner = $this->ownerOf(Typed::string($t->session_id));
            if ($owner !== null && ! $this->routed(Typed::int($t->id))) {
                DB::table('metas')->insert([
                    'metable_type' => ChatThread::class,
                    'metable_id' => $t->id,
                    'key' => 'sms_contractor_user_id',
                    'value' => Typed::string(data_get($owner, 'user_id')),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // NOTE: a strict UNIQUE(origin_type, session_id) is intentionally NOT added: MySQL can't express a partial
        // unique (live rows only), a soft-deleted duplicate may legitimately coexist. More in
        // docs/internal/audit/2026_06_26_120000_fix_sms_thread_routing.md.
    }

    public function down(): void
    {
        // Data backfill is not reversible; nothing to drop.
    }

    /** The phone settings of the business number, the second half of session_id sms:{from}|{to}. */
    private function ownerOf(string $sessionId): ?object
    {
        $business = trim(explode('|', $sessionId)[1] ?? '');

        return $business === '' ? null : DB::table('app_phone_settings')->where('telnyx_number', $business)->first();
    }

    /** Whether the thread is already routed, under either metable type. */
    private function routed(int $threadId): bool
    {
        return DB::table('metas')
            ->whereIn('metable_type', [ChatThread::class, 'chat_thread'])
            ->where('metable_id', $threadId)
            ->where('key', 'sms_contractor_user_id')
            ->exists();
    }
};
