<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Messaging\RelayLatestReplyAction;
use App\Contracts\Ai\ConversationAssistantContract;
use App\Jobs\Concerns\SetsAiContext;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\User;
use App\Notifications\AiReplyNotifier;
use App\Services\Telnyx\TelnyxService;
use App\Support\Typed;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateAiReply implements ShouldQueue
{
    use Queueable;
    use SetsAiContext;

    /**
     * Stop after 3 genuine failures. Attempts spent being released back by the WithoutOverlapping lock are NOT counted
     * here (that is what $tries would do), so contention on a busy thread never burns the retry budget meant for real
     * AI errors.
     */
    public int $maxExceptions = 3;

    /** Hard per-attempt timeout. */
    public int $timeout = 60;

    /**
     * @param  array<string, mixed>  $newMessage  the message being answered
     * @param  string  $language  the reply's language (ISO code, e.g. 'es' / 'en')
     */
    public function __construct(public int|string $threadId, public array $newMessage, public string $language = 'es')
    {
        $this->onQueue(config('ai.queue', 'ai'));
    }

    /**
     * @return WithoutOverlapping[]
     */
    public function middleware(): array
    {
        return [
            new WithoutOverlapping('ai:thread:'.$this->threadId)
                ->releaseAfter(10)
                ->expireAfter(60),
        ];
    }

    /**
     * Upper bound on the job's lifetime. With $tries replaced by $maxExceptions, a job released repeatedly by the
     * overlap lock would otherwise retry forever; this caps it at two minutes so a customer's text is never left
     * waiting indefinitely.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes(2);
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        // Backoff progresivo: 3s, 10s, 30s
        return [3, 10, 30];
    }

    public function handle(): void
    {
        Log::debug('[GenerateAiReply] Starting job', ['threadId' => $this->threadId]);
        $thread = ChatThread::find($this->threadId);
        if ($thread === null) {
            Log::warning('[GenerateAiReply] Thread not found', ['threadId' => $this->threadId]);

            return;
        }

        // A private instruction from the contractor gets through a take-over: they are briefing the assistant.
        $isInternal = Typed::given($this->newMessage['is_internal'] ?? false);
        $content = trim(Typed::string($this->newMessage['content'] ?? ($this->newMessage['Message'] ?? '')));
        $standDown = $this->reasonToStandDown($thread, $isInternal) ?? ($content === '' ? ['Ignored empty input', []] : null);
        if ($standDown !== null) {
            Log::info('[GenerateAiReply] '.$standDown[0], ['threadId' => $this->threadId] + $standDown[1]);
            $thread->markAiGenerating(false);

            return;
        }

        $thread->markAiGenerating(true);
        $user = User::find(Typed::int($this->newMessage['user_id'] ?? 0));
        if ($user !== null) {
            Auth::setUser($user);
        }

        // Who the calls below are for: the author of the message (none for a customer texting in) and the conversation.
        $this->setAiContext(userId: $user?->id, chatThreadId: (int) $thread->id);

        try {
            resolve(ConversationAssistantContract::class)->handle($thread, $this->newMessage, $this->language);
            // A private exchange stays private: nothing goes out over SMS.
            if (! $isInternal) {
                $this->afterTheReply($thread);
            }
        } catch (Throwable $throwable) {
            Log::error('[GenerateAiReply] AI processing failed', [
                'threadId' => $this->threadId,
                'error' => $throwable->getMessage(),
                'trace' => $throwable->getTraceAsString(),
                'attempt' => $this->attempts(),
            ]);

            throw $throwable;
        } finally {
            $thread->markAiGenerating(false);
        }
    }

    /**
     * Handle job failure after all retries exhausted
     */
    public function failed(Throwable $exception): void
    {
        Log::error('[GenerateAiReply] Job failed permanently after all retries', [
            'threadId' => $this->threadId,
            'error' => $exception->getMessage(),
            'class' => $exception::class,
        ]);

        $thread = ChatThread::find($this->threadId);
        if (($thread === null)) {
            return;
        }

        $thread->markAiGenerating(false);

        ChatMessage::create([
            'thread_id' => $thread->id,
            'role' => 'assistant',
            'content' => $this->failureNotice(),
            'metadata' => [
                'ai_result' => [
                    'action' => 'failed',
                    'error_type' => 'job_failed_permanent',
                ],
            ],
        ]);
    }

    /**
     * Why this job does not answer: the contractor took the conversation over, the line's owner has no Workforce, or
     * the customer has said more since and the job for that message answers everything. See docs/internal/audit/GenerateAiReply.md.
     *
     * @return array{string, array<string, mixed>}|null
     */
    private function reasonToStandDown(ChatThread $thread, bool $isInternal): ?array
    {
        $sms = $thread->origin_type === 'sms';
        if (! $isInternal && $sms && ! (bool) ($thread->is_ai_active ?? true)) {
            return ['Skipped: contractor took over (is_ai_active=false)', []];
        }

        if ($sms && ! $this->lineOwnerHasWorkforce($thread)) {
            return ['Skipped: the owner of the line has no Workforce plan', []];
        }

        return ! $isInternal && $sms ? $this->saidMoreSince($thread) : null;
    }

    /** @return array{string, array<string, mixed>}|null */
    private function saidMoreSince(ChatThread $thread): ?array
    {
        $answering = Typed::int($this->newMessage['id'] ?? 0);
        $newest = Typed::int(ChatMessage::where('thread_id', $thread->id)->where('role', 'user')->max('id'));

        return $answering > 0 && $newest > $answering
            ? ['Stood down: the customer has said more since', ['answering' => $answering, 'newest' => $newest]]
            : null;
    }

    /**
     * The reply texted back from the business number, the contractor told, and the customer's memory refreshed off the
     * hot path; each best-effort, never failing the job.
     */
    private function afterTheReply(ChatThread $thread): void
    {
        try {
            resolve(RelayLatestReplyAction::class)->execute($thread->refresh(), resolve(TelnyxService::class));
        } catch (Throwable $throwable) {
            Log::warning('[GenerateAiReply] SMS relay failed: '.$throwable->getMessage());
        }

        // The contractor watches the assistant work for them (SMS only, not when texting their own line to self-book).
        try {
            resolve(AiReplyNotifier::class)->notify($thread->refresh());
        } catch (Throwable $throwable) {
            Log::warning('[GenerateAiReply] AI reply push failed: '.$throwable->getMessage());
        }

        if ($thread->origin_type === 'sms') {
            resolve(ConversationAssistantContract::class)->rememberLater($thread);
        }
    }

    /** A line with no owner on record is left as it was. */
    private function lineOwnerHasWorkforce(ChatThread $thread): bool
    {
        $owner = User::query()->find(Typed::int($thread->getMeta('sms_contractor_user_id')));

        return $owner === null || $owner->may('sms.compose');
    }

    /**
     * User-facing apology when the AI reply gives up, in the customer's
     * language. Kept self-contained (not app()->getLocale()) because this runs
     * in a queue worker where the request locale is not set.
     */
    private function failureNotice(): string
    {
        return str_starts_with($this->language, 'es')
            ? 'Disculpa, en este momento no puedo procesar tu solicitud. Nuestro equipo '.
              'ya fue notificado. Intenta de nuevo más tarde o contáctanos si el problema continúa.'
            : "I apologize, but I'm unable to process your request at the moment. ".
              'Our team has been told. Try again later, or call us if it keeps happening.';
    }
}
