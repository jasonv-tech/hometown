<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Actions\Chat\ListInboxThreadsAction;
use App\Actions\Chat\SendChatMessageAction;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * The pro's conversations through the Business API, without the assistant's actions: read the threads and their
 * messages, and write as the pro. A reply on a text conversation goes out by SMS, as it does from the app.
 */
final class MessagesController
{
    use ServesTheBusiness;

    public function threads(Request $request, ListInboxThreadsAction $inbox): JsonResponse
    {
        Validator::validate($request->all(), ['updated_since' => ['sometimes', 'date']]);
        $threads = $inbox->execute($this->subject()->userId, 'contractor');
        if ($request->filled('updated_since')) {
            $since = $this->parseAt($request->string('updated_since')->toString());
            $threads = $threads->filter(static fn (ChatThread $thread): bool => $thread->updated_at !== null && $thread->updated_at->greaterThan($since));
        }

        return new JsonResponse(['object' => 'list', 'data' => $threads->take(100)->map(fn (ChatThread $thread): array => [
            'id' => $thread->publicId(), 'object' => 'thread', 'channel' => $thread->origin_type === 'sms' ? 'sms' : 'chat',
            'updated_at' => $this->at($thread->updated_at), 'created_at' => $this->at($thread->created_at),
        ])->values(), 'has_more' => $threads->count() > 100]);
    }

    public function messages(Request $request, string $id, ListInboxThreadsAction $inbox): JsonResponse
    {
        $thread = $this->thread($id, $inbox);
        $query = ChatMessage::query()->where('thread_id', $thread->id)->where('is_internal', false);

        return $this->page($request, $query, fn (ChatMessage $message): array => [
            'id' => $message->publicId(), 'object' => 'message', 'role' => $message->role, 'text' => $message->content,
            'created_at' => $this->at($message->created_at),
        ]);
    }

    public function send(Request $request, string $id, ListInboxThreadsAction $inbox, SendChatMessageAction $send): JsonResponse
    {
        $data = ValidInput::of($request->all(), ['text' => ['required', 'string', 'max:1600']]);
        $thread = $this->thread($id, $inbox);
        [$message] = $send->execute($thread, $this->pro(), ['message' => Typed::string($data['text'] ?? null), 'from_homie' => false, 'internal' => false, 'language' => 'en'], []);

        return new JsonResponse(['id' => $message->publicId(), 'object' => 'message', 'role' => $message->role, 'text' => $message->content, 'created_at' => $this->at($message->created_at)], 201);
    }

    private function thread(string $id, ListInboxThreadsAction $inbox): ChatThread
    {
        $thread = $inbox->execute($this->subject()->userId, 'contractor')->first(static fn (ChatThread $t): bool => $t->publicId() === $id);

        return $thread instanceof ChatThread ? $thread : throw Problem::make('not_found', "No thread has the id {$id}.");
    }
}
