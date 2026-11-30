<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Models\ChatParticipant;
use App\Models\ChatRead;
use App\Models\ChatThread;
use Illuminate\Support\Facades\DB;

/** The one direct message between two people, opened the first time and found every time after. */
final class OpenDirectMessageAction
{
    /** @return array{0: ChatThread, 1: bool} the conversation, and whether it was opened just now */
    public function execute(int $userId, int $peerId): array
    {
        $existing = ChatThread::query()->where('origin_type', 'dm')
            ->whereIn('id', ChatParticipant::query()->select('thread_id')->where('user_id', $userId))
            ->whereIn('id', ChatParticipant::query()->select('thread_id')->where('user_id', $peerId))
            ->latest('updated_at')->first();
        if ($existing instanceof ChatThread) {
            return [$existing, false];
        }

        return [DB::transaction(static function () use ($userId, $peerId): ChatThread {
            $thread = ChatThread::query()->create(['origin_type' => 'dm', 'is_ai_chat' => false]);
            foreach ([$userId, $peerId] as $person) {
                ChatParticipant::query()->create(['thread_id' => $thread->id, 'user_id' => $person, 'joined_at' => now()]);
            }

            ChatRead::query()->create(['thread_id' => $thread->id, 'user_id' => $userId, 'read_at' => now()]);

            return $thread;
        }), true];
    }
}
