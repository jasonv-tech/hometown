<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Chat\MarkConversationReadAction;
use App\Actions\Messaging\RecordProTextAction;
use App\Actions\Messaging\RelayOutboundTextAction;
use App\Actions\Messaging\SetHomieAnsweringAction;
use App\Http\Controllers\Controller;
use App\Http\Support\ProConversationCard;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Support\Phone;
use App\Support\Typed;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

class ContractorMessagesController extends Controller
{
    private const array SEND_MESSAGE_RULES = [
        'message' => ['required', 'string', 'max:5000'],
    ];

    /** Conversations per page; older ones load on request. */
    private const int PAGE = 50;

    public function index(Request $request): Factory|View
    {
        $user = $this->actor($request);
        [$threads, $hasMore] = $this->page($user, 1);

        // A link to a conversation opens it even when it is older than the first page.
        $linked = $request->integer('thread');
        if ($linked > 0 && $threads->doesntContain('id', $linked)) {
            $threads = $threads->concat(ProConversationCard::list(
                ChatThread::query()->newestFirstFor($user)->whereKey($linked)->with($this->relations())->get(),
                $user,
            ))->values();
        }

        return view('web.portal.contractor.messages', [
            'threads' => $threads,
            'hasMore' => $hasMore,
            // "Message" from a customer's page names them by id; the page opens their conversation by email.
            'wantedEmail' => Customer::prefillFor($user->companies()->first()?->id, $request->query('customer_id'))['email'] ?? null,
        ]);
    }

    /** The next page of conversations, for "Show older conversations". */
    public function list(Request $request): JsonResponse
    {
        $page = max(1, $request->integer('page', 1));
        [$threads, $hasMore] = $this->page($this->actor($request), $page);

        return response()->json(['threads' => $threads, 'has_more' => $hasMore]);
    }

    /**
     * A link to one conversation opens the messages page on it.
     */
    public function show(Request $request, int $threadId): RedirectResponse
    {
        $thread = ChatThread::query()->ofPro($this->actor($request))->whereKey($threadId)->firstOrFail();

        return to_route('portal.contractor.messages', ['thread' => $thread->id]);
    }

    /**
     * The pro's reply. In a text conversation it goes to the customer's phone from the pro's line, and answering by
     * hand takes the conversation over from Homie, as it does in the app. A text that cannot go out is not saved, Homie
     * stays as it was, and the pro is told why.
     */
    public function sendMessage(Request $request, int $threadId): JsonResponse
    {
        Validator::validate($request->all(), self::SEND_MESSAGE_RULES);

        $user = $this->actor($request);
        $thread = ChatThread::query()->ofPro($user)->whereKey($threadId)->firstOrFail();
        $text = $request->string('message')->toString();

        $message = $thread->origin_type === 'sms' ? $this->sendByText($thread, $user, $text) : ChatMessage::create([
            'thread_id' => $thread->id,
            'user_id' => $user->id,
            'role' => 'user',
            'content' => $text,
        ]);
        if ($message instanceof JsonResponse) {
            return $message;
        }

        resolve(MarkConversationReadAction::class)->execute($thread, $user);

        return response()->json([
            'success' => true,
            'message' => ProConversationCard::message($message, $user),
        ]);
    }

    /**
     * Take a text conversation over from Homie, or hand it back. Handing it
     * back answers a text that is still waiting.
     */
    public function homie(Request $request, int $threadId): JsonResponse
    {
        Validator::validate($request->all(), ['answering' => ['required', 'boolean']]);

        $user = $this->actor($request);
        $thread = ChatThread::query()->ofPro($user)->where('origin_type', 'sms')->whereKey($threadId)->firstOrFail();
        abort_unless($user->may('sms.compose'), 403, 'Homie answers your texts on the Workforce plan.');

        resolve(SetHomieAnsweringAction::class)->execute($thread, $request->boolean('answering'));

        return response()->json(['ai_answering' => $thread->refresh()->is_ai_active !== false]);
    }

    /** Opening a conversation reads it. */
    public function getMessages(Request $request, int $threadId): JsonResponse
    {
        $user = $this->actor($request);
        $thread = ChatThread::query()->ofPro($user)->whereKey($threadId)->firstOrFail();

        $messages = ChatMessage::query()->where('thread_id', $thread->id)
            ->where('role', '!=', 'system')
            ->where('is_internal', false)->oldest()
            ->orderBy('id')
            ->get(['id', 'thread_id', 'user_id', 'role', 'content', 'metadata', 'created_at']);
        resolve(MarkConversationReadAction::class)->execute($thread, $user);

        return response()->json([
            'success' => true,
            'messages' => $messages->map(fn (ChatMessage $message): array => ProConversationCard::message($message, $user)),
        ]);
    }

    /** A reply by text: refused when the customer turned texts off or the send fails, recorded when it goes. */
    private function sendByText(ChatThread $thread, User $user, string $text): ChatMessage|JsonResponse
    {
        [$phone, $line] = $thread->textPair();
        $who = $this->textedBy($thread);
        $call = ((($readable = Phone::readable($phone)) ?? '') !== '') ? " at {$readable}" : '';

        if (SmsOptOut::covers($phone, $line)) {
            return response()->json([
                'success' => false,
                'message' => "{$who} turned off texts from your line, so this can’t be sent. Call them{$call}.",
            ], 422);
        }

        $sent = resolve(RelayOutboundTextAction::class)->execute($thread, $text);
        if ($sent === null) {
            return response()->json([
                'success' => false,
                'message' => "The text didn’t go through. Try again in a minute, or call {$who}{$call}.",
            ], 422);
        }

        $message = ChatMessage::create([
            'thread_id' => $thread->id,
            'user_id' => $user->id,
            'role' => 'contractor',
            'content' => $text,
            'metadata' => ['channel' => 'sms', 'outbound' => true],
        ]);
        resolve(RecordProTextAction::class)->execute($thread, $message);

        return $message;
    }

    /**
     * One page of conversations, newest first, and whether there are more.
     *
     * @return array{0: Collection<int, array<string, mixed>>, 1: bool}
     */
    private function page(User $user, int $page): array
    {
        $threads = ChatThread::query()->newestFirstFor($user)
            ->with($this->relations())
            ->forPage($page, self::PAGE)
            ->limit(self::PAGE + 1)
            ->get();

        return [ProConversationCard::list($threads->take(self::PAGE), $user), $threads->count() > self::PAGE];
    }

    /** @return list<string> */
    private function relations(): array
    {
        return [
            'participants.user:id,first_name,last_name,email,profile_picture',
            'metas',
            'lastWord',
            'appointment.user:id,first_name,last_name,email,profile_picture',
            'appointment.listing:id,title',
            'appointment.company:id,owner_id',
            'appointment.customer:id,first_name,last_name,email,phone_e164',
        ];
    }

    /** The name the pro knows a texting customer by, or their number. */
    private function textedBy(ChatThread $thread): string
    {
        $customer = Customer::find(Typed::int($thread->getMeta('sms_customer_id')));
        $name = trim(($customer->first_name ?? '').' '.($customer->last_name ?? ''));

        return $name !== '' ? $name : (Phone::readable($thread->textPair()[0]) ?? 'The customer');
    }
}
