<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\GenerateAiReply;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Support\ClosingWords;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Hands a text conversation to Homie when the pro only opened it: the customer answered the pro's opening lines and
 * nobody wrote back. Once the pro answers the customer by hand the conversation is theirs until they switch Homie on
 * (Jason, 30-oct and 6-nov). More in docs/internal/audit/ReactivateSmsAi.md.
 */
class ReactivateSmsAi extends Command
{
    /** How far back a hand reply to the customer still counts as the conversation of the moment. */
    private const int EXCHANGE_HOURS = 24;

    protected $signature = 'sms:reactivate-ai
        {minutes=5 : Minutes after the customer answers the pro\'s opening lines before Homie answers}';

    protected $description = 'Hand the text conversations a pro only opened to the AI when the customer answers';

    public function handle(): int
    {
        $grace = (int) $this->argument('minutes');

        $threads = ChatThread::where('origin_type', 'sms')
            ->where('is_ai_active', false)
            ->get();

        $resumed = 0;
        foreach ($threads as $thread) {
            $last = ChatMessage::where('thread_id', $thread->id)
                ->latest('id')
                ->first();
            if ($last === null || ! $this->customerWaits($thread, $last) || $this->proAnsweredByHand($thread, $last)) {
                continue;
            }

            if ($last->created_at?->gt(now()->subMinutes($grace)) !== true) {
                $this->resume($thread, $last, $grace);
                $resumed++;
            }
        }

        $this->info("Resumed AI on {$resumed} SMS thread(s).");

        return self::SUCCESS;
    }

    /**
     * Only the customer waiting resumes the assistant: the last message is theirs, it is not STOP or START (the
     * carrier's words, never answered) nor a closing "Ok" or "Thanks", they did not turn texts off, and the pro did not
     * turn the assistant off.
     */
    private function customerWaits(ChatThread $thread, ChatMessage $last): bool
    {
        return $last->role === 'user'
            && ($last->metadata['keyword'] ?? null) === null
            && ! ClosingWords::only($last->content)
            && ! $thread->textsOptedOut()
            && ! Typed::given($thread->getMeta('ai_manual_off'));
    }

    /**
     * The pro wrote to the customer after the customer wrote, in the day before the text waiting: a conversation they
     * are having, not lines that open one. A reply while Homie was answering is marked ai_handoff.
     */
    private function proAnsweredByHand(ChatThread $thread, ChatMessage $last): bool
    {
        if ($thread->getMeta('ai_handoff') !== null) {
            return true;
        }

        $customerWrote = false;
        $exchange = ChatMessage::where('thread_id', $thread->id)
            ->whereIn('role', ['user', 'contractor'])
            ->where('is_internal', false)
            ->where('id', '<', $last->id)
            ->where('created_at', '>=', $last->created_at?->copy()->subHours(self::EXCHANGE_HOURS) ?? now()->subHours(self::EXCHANGE_HOURS))
            ->orderBy('id')
            ->pluck('role');
        foreach ($exchange as $role) {
            if ($role === 'contractor' && $customerWrote) {
                return true;
            }

            $customerWrote = $customerWrote || $role === 'user';
        }

        return false;
    }

    private function resume(ChatThread $thread, ChatMessage $last, int $grace): void
    {
        $lang = Typed::filled($thread->getMeta('sms_language')) ?? 'en';
        $thread->forceFill(['is_ai_active' => true])->save();
        dispatch(new GenerateAiReply($thread->id, $last->toArray(), $lang))->onQueue('ai');

        Log::info('[ReactivateSmsAi] Resumed AI on idle SMS thread.', [
            'thread' => $thread->id,
            'idle_minutes' => $grace,
        ]);
    }
}
