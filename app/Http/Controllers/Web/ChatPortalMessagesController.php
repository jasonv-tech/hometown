<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Chat\FindPortalChatAction;
use App\Contracts\Ai\ConversationAssistantContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendChatMessageRequest;
use App\Models\ChatAttachment;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\User;
use App\Services\ChatImageService;
use App\Support\FreshSlots;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/** One conversation of the web chat: what was said in it, and a new message, answered by Homie in an assistant chat. */
final class ChatPortalMessagesController extends Controller
{
    public function __construct(private readonly FindPortalChatAction $find) {}

    public function getMessages(Request $request, string $chatId): JsonResponse
    {
        try {
            $user = $this->actor($request);
            $chat = $this->find->execute($user, (int) $chatId);
            // System notes are the assistant's own bookkeeping: shown, they read as its reply.
            $messages = ChatMessage::query()->where('thread_id', $chat->id)->where('role', '!=', 'system')->with(['user', 'attachments'])->oldest()->get();
            $rows = $messages->map(static fn (ChatMessage $message): array => [
                'id' => $message->id, 'thread_id' => $message->thread_id, 'user_id' => $message->user_id, 'role' => $message->role,
                'content' => $message->content, 'metadata' => $message->metadata, 'created_at' => $message->created_at,
                // Only who wrote it, never their email, phone or notes.
                'user' => $message->user?->only(['id', 'first_name']),
                'attachments' => $message->attachments->map(self::attachment(...)),
            ]);
            $signals = $this->signals($messages->last()?->metadata);
            $firstAsk = $chat->is_ai_chat ? $chat->messages()->where('role', 'user')->oldest('id')->value('content') : null;
            $companyId = $user->active_profile === 'contractor' ? $user->company?->id : null;
            // A thread opened from a link is not in the page's list: it brings its own name.
            $chat->setAttribute('chat_name', $chat->nameFor($companyId !== null && $chat->appointment?->company_id === $companyId, is_string($firstAsk) ? $firstAsk : null));

            return response()->json([
                // What the page reads about the thread, not the thread with its appointment and company.
                'chat' => $chat->only(['id', 'chat_name', 'is_ai_chat', 'appointment_id']), 'messages' => $rows,
                'scheduling_complete' => $signals['scheduling_complete'] || $chat->appointment_id !== null, 'appointment_id' => $chat->appointment_id,
                'proposed_times' => $signals['proposed_times'], 'selected_option' => $signals['selected_option'],
                'info_request' => $signals['info_request'], 'info_nudge' => $signals['info_nudge'],
            ]);
        } catch (Throwable $throwable) {
            Log::error('[ChatPortal] getMessages failed', ['error' => $throwable->getMessage(), 'chat_id' => $chatId, 'user_id' => $request->user()?->id]);

            return response()->json(['error' => 'We couldn’t load the messages. Try again.', 'messages' => []], 500);
        }
    }

    public function sendMessage(SendChatMessageRequest $request, string $chatId, ChatImageService $images): JsonResponse
    {
        try {
            $user = $this->actor($request);
            $chat = $chatId === 'new' ? $this->start($user) : $this->find->execute($user, (int) $chatId);
            $files = $request->file('images');
            $files = is_array($files) ? array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile)) : [];
            $text = $request->string('message')->toString();
            $message = ChatMessage::query()->create([
                'thread_id' => $chat->id, 'user_id' => $user->id, 'role' => 'user', 'content' => $text === '' && $files !== [] ? '[Image]' : $text,
                'metadata' => ['has_attachments' => $files !== []],
            ]);
            $attachments = $files !== [] ? $images->processImages($message, $files, $user) : [];
            $reply = ['ai_response' => null, 'proposed_times' => null, 'selected_option' => null, 'scheduling_complete' => false, 'appointment_id' => null, 'info_request' => null, 'info_nudge' => null];
            // Only an assistant chat gets an answer from Homie, never a conversation with a pro.
            if ($chat->is_ai_chat && $request->boolean('is_ai_message', true)) {
                $reply = $this->answer($chat, $user) + $reply;
            }

            return response()->json(['success' => true, 'message' => $message->load('attachments'), 'chat_id' => $chat->id,
                'attachments' => collect($attachments)->map(self::attachment(...)), ...$reply]);
        } catch (ValidationException $invalid) {
            throw $invalid;
        } catch (Throwable $throwable) {
            Log::error('[ChatPortal] sendMessage failed', ['error' => $throwable->getMessage(), 'chat_id' => $chatId, 'user_id' => $request->user()?->id]);

            return response()->json(['success' => false, 'error' => 'We couldn’t send your message. Try again.', 'message' => null], 500);
        }
    }

    private function start(User $user): ChatThread
    {
        $chat = ChatThread::query()->create(['is_ai_chat' => true]);
        ChatParticipant::query()->create(['thread_id' => $chat->id, 'user_id' => $user->id]);

        return $chat;
    }

    /**
     * Homie's turn, the same scheduling flow the app gets; when it fails the customer reads that, not silence.
     *
     * @return array<string, mixed>
     */
    private function answer(ChatThread $chat, User $user): array
    {
        try {
            $result = resolve(ConversationAssistantContract::class)->handle($chat->refresh(), [], $user->language ?? 'en');
        } catch (Throwable $throwable) {
            Log::error('[ChatPortal] AI response failed', ['error' => $throwable->getMessage(), 'chat_id' => $chat->id]);
            ChatMessage::query()->create(['thread_id' => $chat->id, 'user_id' => null, 'role' => 'assistant', 'content' => "I'm having trouble connecting right now. Try again in a minute."]);

            return [];
        }

        $reply = [
            'ai_response' => $result['next_question'] ?? $result['summary'] ?? null, 'action' => $result['action'] ?? 'ask', 'progress' => $result['progress'] ?? 0,
            ...array_filter($this->signals(['ai_result' => $result]), static fn (mixed $value): bool => $value !== null && $value !== false),
        ];
        $booked = $result['appointment_id'] ?? null;
        if (filter_var($result['scheduling_complete'] ?? false, FILTER_VALIDATE_BOOLEAN) && $booked !== null && $booked !== 0) {
            return [...$reply, 'scheduling_complete' => true, 'appointment_id' => $booked, 'contractor_thread_id' => $result['contractor_thread_id'] ?? null];
        }

        $chat->refresh();

        return $chat->appointment_id !== null ? [...$reply, 'scheduling_complete' => true, 'appointment_id' => $chat->appointment_id] : $reply;
    }

    /**
     * What the last message says about booking: done, times still ahead, the pro picked, a form to fill or a link to suggest.
     *
     * @return array{scheduling_complete: bool, proposed_times: list<mixed>|null, selected_option: mixed, info_request: array<array-key, mixed>|null, info_nudge: array<array-key, mixed>|null}
     */
    private function signals(mixed $metadata): array
    {
        $meta = is_array($metadata) ? $metadata : [];
        $ai = is_array($meta['ai_result'] ?? null) ? $meta['ai_result'] : [];
        $times = is_array($ai['proposed_times'] ?? null) ? array_values(FreshSlots::only(array_values($ai['proposed_times']))) : [];

        return [
            'scheduling_complete' => filter_var($meta['scheduling_complete'] ?? false, FILTER_VALIDATE_BOOLEAN) || filter_var($meta['appointment_confirmed'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'proposed_times' => $times === [] ? null : $times,
            'selected_option' => ($ai['selected_option'] ?? null) === [] ? null : ($ai['selected_option'] ?? null),
            'info_request' => $this->form($ai['info_request'] ?? null),
            'info_nudge' => $this->nudge($ai['info_nudge'] ?? null),
        ];
    }

    /** @return array<array-key, mixed>|null the form Homie asks the customer to fill, when it names its fields */
    private function form(mixed $request): ?array
    {
        return is_array($request) && is_array($request['fields'] ?? null) && $request['fields'] !== [] ? $request : null;
    }

    /** @return array<array-key, mixed>|null a suggested link, to a path on this site only, as the streaming chat allows */
    private function nudge(mixed $nudge): ?array
    {
        $link = is_array($nudge) && is_string($nudge['cta_url'] ?? null) ? $nudge['cta_url'] : '';

        return is_array($nudge) && $link !== '' && str_starts_with($link, '/') && ! str_starts_with($link, '//') ? $nudge : null;
    }

    /** @return array<string, mixed> */
    private static function attachment(ChatAttachment $file): array
    {
        return ['id' => $file->id, 'url' => $file->url, 'thumbnail_url' => $file->thumbnail_url, 'original_name' => $file->original_name,
            'mime_type' => $file->mime_type, 'width' => $file->width, 'height' => $file->height];
    }
}
