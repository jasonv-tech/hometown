<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Chat\FindOwnThreadAction;
use App\Actions\Chat\ListInboxThreadsAction;
use App\Actions\Chat\MarkConversationReadAction;
use App\Actions\Chat\OpenDirectMessageAction;
use App\Actions\Chat\SendChatMessageAction;
use App\Actions\Chat\StartChatAction;
use App\Actions\Chat\StartSmsConversationAction;
use App\Actions\Messaging\SetHomieAnsweringAction;
use App\Domain\Messaging\NoBusinessLine;
use App\Http\Requests\SendChatMessageRequest;
use App\Http\Resources\Chat\InboxPrefetch;
use App\Http\Resources\Chat\InboxThreadResource;
use App\Http\Resources\Chat\ThreadResource;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatRead;
use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

/** The app's conversations: the inbox, one conversation and its messages, starting one, and the small signals of a live chat. */
final class ChatController extends Controller
{
    /**
     * The inbox of the tab the app shows (?surface=), so a person with both profiles keeps two inboxes. It is polled every
     * few seconds: an unchanged list answers 304 to its ETag, compared weakly because proxies add W/ and clients send lists.
     */
    public function index(Request $request, ListInboxThreadsAction $inbox): JsonResponse|Response
    {
        $user = $this->actor($request);
        $asked = $request->query('surface');
        $surface = is_string($asked) && in_array($asked, ['contractor', 'client'], true) ? $asked : ($user->active_profile ?? 'client');
        $threads = $inbox->execute($user->id, $surface);
        $prefetch = InboxPrefetch::for($threads, $user->id);
        $rows = [];
        foreach ($threads as $thread) {
            $rows[] = InboxThreadResource::of($thread, $surface, $user->id, $prefetch);
        }

        $etag = '"'.md5((string) json_encode($rows)).'"';
        $sent = array_map(static fn (string $tag): string => (string) preg_replace('/^W\//', '', trim($tag)), explode(',', (string) $request->header('If-None-Match')));

        return in_array($etag, $sent, true) ? response()->noContent(304)->header('ETag', $etag) : response()->json($rows)->header('ETag', $etag);
    }

    /** The one direct message between the person and another pro, opened the first time. */
    public function directMessage(Request $request, OpenDirectMessageAction $open): JsonResponse
    {
        Validator::validate($request->all(), ['peer_id' => ['required', 'integer', 'exists:users,id']]);
        $user = $this->actor($request);
        $peer = $request->integer('peer_id');
        if ($peer === $user->id) {
            return response()->json(['error' => 'You cannot message yourself.'], 422);
        }

        try {
            [$thread, $opened] = $open->execute($user->id, $peer);
        } catch (Throwable $throwable) {
            Log::error('Failed to create DM thread', ['error' => $throwable]);

            return response()->json(['error' => 'Could not start the message.'], 500);
        }

        return response()->json(['thread_id' => $thread->id], $opened ? 201 : 200);
    }

    /** A pro texts a customer from the inbox, from their business line; with no line yet the app sends them to set one up. */
    public function startSms(Request $request, StartSmsConversationAction $start): JsonResponse
    {
        Validator::validate($request->all(), [
            'phone' => ['required', 'string', 'max:32'], 'customer_id' => ['nullable', 'integer'], 'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:32'], 'message' => ['required', 'string'], 'language' => ['nullable', 'string', 'max:10'],
        ]);
        $user = $this->actor($request);
        if (($user->active_profile ?? null) !== 'contractor') {
            return response()->json(['error' => 'Only contractors can text customers.'], 403);
        }

        $message = trim($request->string('message')->toString());
        if ($message === '') {
            return response()->json(['error' => 'Message is empty.'], 422);
        }

        try {
            $thread = $start->execute($user, [
                'phone' => $request->string('phone')->toString(), 'customer_id' => $request->filled('customer_id') ? $request->integer('customer_id') : null,
                'customer_name' => $request->filled('customer_name') ? $request->string('customer_name')->toString() : null, 'message' => $message,
            ]);
        } catch (NoBusinessLine) {
            return response()->json(['error' => 'no_business_line'], 422);
        } catch (Throwable $throwable) {
            Log::error('Failed to start SMS thread', ['error' => $throwable->getMessage()]);

            return response()->json(['error' => 'Could not start the message.'], 500);
        }

        return response()->json(['thread_id' => $thread->id], 201);
    }

    /** A new chat with Homie or with no one yet; a thread about a job is opened for its two people elsewhere. */
    public function store(Request $request, StartChatAction $start): JsonResponse
    {
        Validator::validate($request->all(), ['is_ai_chat' => ['required', 'boolean'], 'message' => ['nullable', 'string'], 'language' => ['nullable', 'string']]);
        try {
            $thread = $start->execute($this->actor($request), $request->boolean('is_ai_chat'), $this->text($request, 'message'), $this->language($request));
        } catch (Throwable $throwable) {
            Log::error('Failed to create chat thread', ['error' => $throwable]);

            return response()->json(['error' => 'Could not create chat'], 500);
        }

        return response()->json(['message' => 'Chat created successfully', 'thread_id' => $thread->id], 201);
    }

    /** One conversation the person takes part in, whatever profile they are browsing as. */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $this->actor($request);
        $thread = FindOwnThreadAction::query($user->id)->whereKey($id)->with([
            'participants.user:id,first_name,last_name,profile_picture',
            'appointment:id,status,scheduled_at,user_id,company_id',
            'appointment.company:id,name,logo_url,owner_id',
            'appointment.company.owner:id,first_name,last_name,profile_picture',
        ])->firstOrFail();

        return response()->json(ThreadResource::of($thread, $user->id));
    }

    public function addMessage(SendChatMessageRequest $request, int $threadId, SendChatMessageAction $send): JsonResponse
    {
        $user = $this->actor($request);
        $thread = FindOwnThreadAction::query($user->id)->whereKey($threadId)->firstOrFail();
        $files = $request->file('images');
        $photos = array_values(array_filter(is_array($files) ? $files : [], static fn (mixed $file): bool => $file instanceof UploadedFile));
        [$message, $attachments] = $send->execute($thread, $user, [
            'message' => $this->text($request, 'message'), 'from_homie' => $request->boolean('is_ai_response'),
            'internal' => $request->boolean('internal'), 'language' => $this->language($request),
        ], $photos);

        return response()->json(['success' => true, 'message' => 'Message sent', 'data' => [
            'id' => $message->id, 'thread_id' => $message->thread_id, 'role' => $message->role, 'content' => $message->content,
            'user_id' => $message->user_id, 'created_at' => $message->created_at,
            'attachments' => array_map(ThreadResource::attachment(...), $attachments),
        ]], 201);
    }

    public function hasNewMessages(Request $request, int $threadId, int $lastId): JsonResponse
    {
        $this->joined($request, $threadId);
        $latest = ChatMessage::query()->where('thread_id', $threadId)->latest('id')->first();

        return response()->json(['new' => $latest instanceof ChatMessage && $latest->id > $lastId, 'last_id' => $latest->id ?? 0, 'count' => ChatMessage::query()->where('thread_id', $threadId)->count()]);
    }

    public function aiStatus(Request $request, int $threadId): JsonResponse
    {
        return response()->json(['is_ai_generating' => (bool) $this->joined($request, $threadId)->is_ai_generating]);
    }

    /** The app's two-second poll for a live chat: a new message, Homie writing, the other side typing, and when they last read. */
    public function pulse(Request $request, int $threadId): JsonResponse
    {
        $user = $this->actor($request);
        $thread = $this->own($user, $threadId);
        $latest = ChatMessage::query()->where('thread_id', $threadId)->max('id');
        $others = ChatParticipant::query()->where('thread_id', $threadId)->whereNotNull('user_id')->where('user_id', '!=', $user->id)->pluck('user_id')->all();

        return response()->json([
            'new' => (is_numeric($latest) ? (int) $latest : 0) > $request->integer('last'),
            'last_id' => is_numeric($latest) ? (int) $latest : 0,
            'ai_generating' => (bool) $thread->is_ai_generating,
            'others_typing' => array_any($others, static fn (mixed $other): bool => is_scalar($other) && Cache::has("chat:typing:{$threadId}:{$other}")),
            'read_at_others' => ChatRead::query()->where('thread_id', $threadId)->where('user_id', '!=', $user->id)->max('read_at'),
        ]);
    }

    /** A typing beacon that lasts six seconds; the other side reads it through pulse(). */
    public function typing(Request $request, int $threadId): Response
    {
        $user = $this->actor($request);
        $this->own($user, $threadId);
        Cache::put("chat:typing:{$threadId}:{$user->id}", 1, now()->addSeconds(6));

        return response()->noContent();
    }

    /** Read by the person: their receipts, badges and the bell. */
    public function markRead(Request $request, int $threadId, MarkConversationReadAction $read): JsonResponse
    {
        $user = $this->actor($request);
        $read->execute($this->own($user, $threadId), $user);

        return response()->json(['ok' => true]);
    }

    /** The pro takes a conversation over from Homie, or hands it back; on SMS handing back answers a text still waiting. */
    public function setAiActive(Request $request, int $threadId): JsonResponse
    {
        Validator::validate($request->all(), ['active' => ['required', 'boolean']]);
        $thread = FindOwnThreadAction::query($this->actor($request)->id)->whereKey($threadId)->firstOrFail();
        $active = $request->boolean('active');
        if ($thread->origin_type === 'sms') {
            resolve(SetHomieAnsweringAction::class)->execute($thread, $active);
        } else {
            $thread->forceFill(['is_ai_active' => $active])->save();
        }

        return response()->json(['is_ai_active' => (bool) $thread->is_ai_active]);
    }

    public function deleteMessage(Request $request, int $threadId, int $messageId): JsonResponse
    {
        $thread = resolve(FindOwnThreadAction::class)->execute($threadId, $this->actor($request)->id);
        $message = $thread instanceof ChatThread ? ChatMessage::query()->where('thread_id', $threadId)->find($messageId) : null;
        if (! $message instanceof ChatMessage) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $message->delete();

        return response()->json(['ok' => true]);
    }

    /** The conversation and its messages, whether or not the models soft delete. */
    public function deleteThread(Request $request, int $threadId): JsonResponse
    {
        $thread = resolve(FindOwnThreadAction::class)->execute($threadId, $this->actor($request)->id);
        if (! $thread instanceof ChatThread) {
            return response()->json(['message' => 'Not found'], 404);
        }

        ChatMessage::query()->where('thread_id', $threadId)->delete();
        $thread->delete();

        return response()->json(['ok' => true]);
    }

    /** A conversation the person takes part in, by participant row only: no other thread's state is ever read. */
    private function joined(Request $request, int $threadId): ChatThread
    {
        return ChatThread::query()->whereIn('id', ChatParticipant::query()->select('thread_id')->where('user_id', $this->actor($request)->id))->findOrFail($threadId);
    }

    private function own(User $user, int $threadId): ChatThread
    {
        $thread = resolve(FindOwnThreadAction::class)->execute($threadId, $user->id);
        abort_unless($thread instanceof ChatThread, 404);

        return $thread;
    }

    private function text(Request $request, string $field): ?string
    {
        return $request->filled($field) ? $request->string($field)->toString() : null;
    }

    private function language(Request $request): string
    {
        return $request->filled('language') ? $request->string('language')->toString() : app()->getLocale();
    }
}
