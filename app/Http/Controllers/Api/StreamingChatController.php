<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Contracts\Ai\ConversationAssistantContract;
use App\Contracts\Ai\PublicChatContract;
use App\Http\Support\AssistantCards;
use App\Http\Support\PublicChatGuard;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Support\GuestSession;
use App\Support\Typed;
use Closure;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Sleep;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StreamingChatController
{
    /**
     * Stream public guest chat response in real-time (SSE).
     * POST /api/chat/stream
     */
    public function streamPublicChat(Request $request, PublicChatContract $publicChatService, PublicChatGuard $guard): JsonResponse|StreamedResponse
    {
        $refused = $guard->refuseBot($request);
        if ($refused instanceof JsonResponse) {
            return $refused;
        }

        try {
            Validator::validate($request->all(), [
                'message' => 'required|string|max:2000',
                'session_id' => GuestSession::rules(),
            ] + PublicChatGuard::IMAGE_RULES);

            // The same checks as /public-chat/send, before the stream opens:
            // the page falls back to that door on any error and reads the
            // same answers from both.
            $images = $request->file('images', []);
            $images = is_array($images) ? array_values(array_filter($images, static fn (mixed $image): bool => $image instanceof UploadedFile)) : [];
            $refused = $guard->refuseVisitor($request, $images);
            if ($refused instanceof JsonResponse) {
                return $refused;
            }

            $guard->admit($request);

            return $this->streamed('Public', function () use ($images, $publicChatService, $guard, $request): array {
                $response = $publicChatService->chat(
                    message: $request->string('message')->toString(),
                    sessionId: $request->string('session_id')->toString(),
                    imageFiles: $images
                );
                $guard->countImages($request, count($images));

                return $response;
            });
        } catch (Throwable $throwable) {
            return $this->notOpened('Public', $throwable);
        }
    }

    /**
     * Stream portal authenticated chat response in real-time (SSE).
     * POST /api/chats/{chatId}/stream
     */
    public function streamPortalChat(Request $request, int $chatId, ConversationAssistantContract $chatResponseService): JsonResponse|StreamedResponse
    {
        try {
            Validator::validate($request->all(), ['message' => ['required', 'string', 'max:2000']]);

            $userId = $request->user()?->id;
            $thread = ChatThread::query()->whereHas('participants', static fn (QueryBuilder $q): QueryBuilder => $q->where('user_id', $userId))
                ->whereKey($chatId)
                ->firstOrFail();

            // Persist the user message so when the assistant's handle()
            // reads $thread->messages() it picks it up as the latest turn.
            ChatMessage::query()->create([
                'thread_id' => $thread->id,
                'user_id' => $userId,
                'role' => 'user',
                'content' => $request->string('message')->toString(),
            ]);

            return $this->streamed('Portal', function () use ($thread, $chatResponseService): array {
                $result = $chatResponseService->handle($thread->refresh(), []);
                $text = Typed::string($result['next_question'] ?? $result['summary'] ?? '');

                return [
                    'response' => $text,
                    'action' => $result['action'] ?? 'ask',
                    'progress' => $result['progress'] ?? 0,
                    'proposed_times' => $result['proposed_times'] ?? null,
                    'selected_option' => $result['selected_option'] ?? null,
                    'appointment_id' => $result['appointment_id'] ?? null,
                    'scheduling_complete' => ! in_array($result['scheduling_complete'] ?? null, [null, false, 0, '', '0', []], true),
                    // The inline form and the deep-link card the assistant asked for, checked first.
                    'info_request' => AssistantCards::form($result['info_request'] ?? null),
                    'info_nudge' => AssistantCards::nudge($result['info_nudge'] ?? null),
                ];
            });
        } catch (Throwable $throwable) {
            return $this->notOpened('Portal', $throwable);
        }
    }

    /**
     * Opens the stream and sends the answer token by token; a failure after it opened reaches the page as an error event.
     *
     * @param  Closure(): array<string, mixed>  $answer
     */
    private function streamed(string $chat, Closure $answer): StreamedResponse
    {
        return response()->stream(function () use ($chat, $answer): void {
            $this->prepareStream();
            try {
                $this->streamResponseTokens($answer());
            } catch (Throwable $throwable) {
                Log::error($chat.' chat stream failed mid-stream', ['error' => $throwable->getMessage()]);
                $this->sendSSEEvent('error', ['message' => 'We couldn’t answer that. Try again.']);
                $this->flushOutput();
            }
        }, 200, $this->sseHeaders());
    }

    /** Before the stream opens: what was wrong with the message, or a plain apology. */
    private function notOpened(string $chat, Throwable $throwable): JsonResponse
    {
        if ($throwable instanceof ValidationException) {
            return response()->json(['error' => $throwable->getMessage(), 'errors' => $throwable->errors()], 422);
        }

        Log::error($chat.' chat stream failed', ['error' => $throwable->getMessage()]);

        return response()->json(['error' => 'We couldn’t answer that. Try again.'], 422);
    }

    /**
     * Disable buffering so chunks reach the client immediately.
     */
    private function prepareStream(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        @set_time_limit(0);
        @ini_set('zlib.output_compression', '0');
        @ini_set('output_buffering', 'off');
        @ini_set('implicit_flush', '1');
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        @ob_implicit_flush(true);

        // 2KB of padding so browsers (Chrome/Safari) start rendering SSE immediately
        // and nginx flushes its internal buffers
        echo ':'.str_repeat(' ', 2048)."\n\n";
        $this->flushOutput();
    }

    /**
     * @return array<string, string>
     */
    private function sseHeaders(): array
    {
        return [
            'Content-Type' => 'text/event-stream; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
            'Content-Encoding' => 'identity',
        ];
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function streamResponseTokens(array $response): void
    {
        $aiText = Typed::string($response['response'] ?? '');
        $words = preg_split('/(\s+)/u', $aiText, -1, PREG_SPLIT_DELIM_CAPTURE);
        $words = is_array($words) ? $words : [];

        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }

            $this->sendSSEEvent('token', ['chunk' => $word, 'isThinking' => false]);
            $this->flushOutput();
            // Visible typing effect (40ms ~ 25 words per second)
            Sleep::usleep(40_000);
        }

        $this->sendSSEEvent('done', $response);
        $this->flushOutput();
    }

    private function flushOutput(): void
    {
        if (function_exists('ob_flush')) {
            @ob_flush();
        }

        @flush();
    }

    /**
     * Send an SSE formatted event.
     *
     * @param  array<string, mixed>  $data
     */
    private function sendSSEEvent(string $event, array $data): void
    {
        echo "event: {$event}\n";
        echo 'data: '.json_encode($data)."\n\n";
    }
}
