<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Chat\ListPortalChatsAction;
use App\Actions\Chat\MarkConversationReadAction;
use App\Actions\Chat\SuggestChatPromptsAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Client\ChatController;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Notification;
use App\Models\User;
use App\Services\AutocompleteService;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/** The web chat: the page, its list of conversations, the unread badge, and the suggestions under the input. */
final class ChatPortalController extends Controller
{
    public function __construct(private readonly ListPortalChatsAction $chats) {}

    public function index(Request $request): Factory|View
    {
        $user = $this->actor($request);
        // A client gets the full-screen chat with its AI and Services tabs.
        if (($user->active_profile ?? 'client') === 'client') {
            return resolve(ChatController::class)->index($request);
        }

        $user->load('addresses');

        return view('web.chat.portal', ['user' => $user, 'recentChats' => $this->chats->execute($user), 'isContractor' => $this->asContractor($user)]);
    }

    public function getChatList(Request $request): JsonResponse
    {
        try {
            $user = $this->actor($request);

            return response()->json(['success' => true, 'chats' => $this->chats->execute($user), 'isContractor' => $this->asContractor($user)]);
        } catch (Throwable $throwable) {
            Log::error('[ChatPortal] getChatList failed', ['error' => $throwable->getMessage(), 'user_id' => $request->user()?->id]);

            return response()->json(['success' => false, 'error' => 'We couldn’t load your conversations. Try again.', 'chats' => []], 500);
        }
    }

    /** Suggestions for the chat from what the account already says about the person, kept five minutes. */
    public function getPersonalizedPrompts(Request $request, SuggestChatPromptsAction $prompts): JsonResponse
    {
        $user = $this->actor($request);
        $count = min($request->integer('count', 4), 10);

        return response()->json(Cache::remember("personalized_prompts_{$user->id}_{$count}", 300, static fn (): array => $prompts->execute($user, $count)));
    }

    /** Services as the person types: fast matching, or the model once they pause; popular trades for less than two letters. */
    public function autocomplete(Request $request, AutocompleteService $services): JsonResponse
    {
        $query = $request->string('q')->toString();
        $mode = $request->string('mode')->toString() === 'ai' ? 'ai' : 'fast';
        if (strlen(trim($query)) < 2) {
            return response()->json(['query' => $query, 'mode' => $mode, 'suggestions' => [], 'popular' => $services->getPopularCategories(6)]);
        }

        return response()->json(['query' => $query, 'mode' => $mode, 'suggestions' => $services->search($query, $mode, min($request->integer('limit', 5), 10))]);
    }

    /** The thread's message notices read for this person, so the reminder email two hours later does not go out. */
    public function markRead(Request $request, string $chatId, MarkConversationReadAction $markRead): JsonResponse
    {
        $user = $this->actor($request);
        $thread = ChatThread::query()->whereKey((int) $chatId)->whereHas('participants', static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->where('user_id', $user->id))->first();
        if (! $thread instanceof ChatThread) {
            return response()->json(['error' => 'Not your thread'], 403);
        }

        return response()->json(['ok' => true, 'marked_read' => $markRead->execute($thread, $user)]);
    }

    /** The unread count for the badge, and the newest unread message of each thread for the preview popup. */
    public function unread(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(['count' => 0, 'threads' => []]);
        }

        $notices = Notification::query()->where('receiver_id', $user->id)->where('type', 'chat_message_received')
            ->where('notifiable_type', 'chat_message')->where('is_read', false)->orderByDesc('id')->get(['id', 'sender_id', 'notifiable_id', 'message', 'sent_at']);
        if ($notices->isEmpty()) {
            return response()->json(['count' => 0, 'threads' => []]);
        }

        $threadOf = ChatMessage::query()->whereIn('id', $notices->pluck('notifiable_id'))->pluck('thread_id', 'id');
        $senders = User::query()->whereIn('id', $notices->pluck('sender_id')->filter()->unique())->get(['id', 'first_name', 'last_name'])->keyBy('id');
        $threads = [];
        foreach ($notices as $notice) {
            $thread = $threadOf->get($notice->notifiable_id);
            if (! is_int($thread)) {
                continue;
            }

            $threads[$thread] ??= ['thread_id' => $thread, 'unread_count' => 0, 'latest_preview' => mb_substr((string) $notice->message, 0, 160),
                'sender_name' => $this->senderName($notice->sender_id === null ? null : $senders->get($notice->sender_id)), 'sent_at' => $notice->sent_at?->toIso8601String()];
            $threads[$thread]['unread_count']++;
        }

        return response()->json(['count' => $notices->count(), 'threads' => array_values($threads)]);
    }

    private function asContractor(User $user): bool
    {
        return $user->active_profile === 'contractor' && $user->company !== null;
    }

    private function senderName(?User $sender): string
    {
        if (! $sender instanceof User) {
            return 'Homie';
        }

        $name = trim($sender->first_name.' '.$sender->last_name);

        return $name !== '' ? $name : 'Hometown';
    }
}
