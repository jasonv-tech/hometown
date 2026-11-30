<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Ai\AiTaskContract;
use App\Jobs\GenerateAiReply;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatRead;
use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A new chat in the app. With Homie it replaces the person's last empty chat with Homie, opens with Homie's greeting
 * when the person has not written yet, and Homie answers a first message. A thread for a job is opened elsewhere.
 */
final readonly class StartChatAction
{
    public function __construct(private AiTaskContract $ai) {}

    public function execute(User $user, bool $withHomie, ?string $message, string $language): ChatThread
    {
        if ($withHomie) {
            $this->dropEmptyChatWithHomie($user);
        }

        // Written by the model before the transaction opens, so a slow model never holds a lock.
        $opening = $message ?? ($withHomie ? $this->greeting($user, $language) : 'Chat created successfully');
        [$thread, $first] = DB::transaction(static function () use ($user, $withHomie, $message, $opening): array {
            $thread = ChatThread::query()->create(['is_ai_chat' => $withHomie]);
            ChatParticipant::query()->create(['thread_id' => $thread->id, 'user_id' => $user->id, 'joined_at' => now()]);
            if ($withHomie) {
                ChatParticipant::query()->create(['thread_id' => $thread->id, 'user_id' => null, 'joined_at' => now()]);
            }

            // Homie writes with no user: its participant row has none either.
            $first = ChatMessage::query()->create(['thread_id' => $thread->id, 'user_id' => $message === null ? null : $user->id, 'role' => $message === null ? 'assistant' : 'user', 'content' => $opening, 'metadata' => []]);
            ChatRead::query()->create(['thread_id' => $thread->id, 'user_id' => $user->id, 'read_at' => now()]);

            return [$thread, $first];
        });
        if ($withHomie && $message !== null) {
            dispatch(new GenerateAiReply($thread->id, $first->toArray(), $language))->onQueue('ai');
        }

        return $thread;
    }

    private function dropEmptyChatWithHomie(User $user): void
    {
        $last = ChatThread::query()->where('is_ai_chat', true)
            ->whereIn('id', ChatParticipant::query()->select('thread_id')->where('user_id', $user->id))->latest('updated_at')->first();
        if ($last instanceof ChatThread && $last->appointment_id === null) {
            $last->delete();
        }
    }

    /**
     * Homie's first line, written by the model for the person's role: a pro is helped to run the business, a customer to
     * find a pro. The profile in use decides, so a pro browsing as a customer is greeted as one. A short line if the model is down.
     */
    private function greeting(User $user, string $language): string
    {
        $spanish = str_starts_with($language, 'es');
        $first = trim($user->first_name ?? '');
        $pro = ($user->active_profile ?? 'client') === 'contractor';
        $written = $this->ai->run(AiTaskContract::CHAT_GREETING, ['first_name' => $first, 'is_contractor' => $pro, 'spanish' => $spanish]);
        if (is_string($written) && $written !== '') {
            return $written;
        }

        $hi = match (true) {
            $spanish && $first !== '' => "¡Hola, {$first}!",
            $spanish => '¡Hola!',
            $first !== '' => "Hi {$first}!",
            default => 'Hi!',
        };

        return match (true) {
            $pro && $spanish => "{$hi} Soy tu asistente. Pégame el mensaje de un cliente y lo convierto en un trabajo agendado, te armo cotizaciones o te ayudo con tu agenda. ¿Por dónde empezamos?",
            $pro => "{$hi} I'm your assistant. Paste a customer's message and I'll turn it into a scheduled job, draft quotes, or help with your calendar. Where should we start?",
            $spanish => "{$hi} Cuéntame qué necesitas y te consigo un profesional de confianza cerca de ti.",
            default => "{$hi} Tell me what you need done and I'll line up a trusted local pro for you.",
        };
    }
}
