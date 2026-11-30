<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Support\ChatText;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Client-side chat entry point. Unlike the legacy hybrid ChatPortalController, this view is strictly client-facing: it
 * exposes the AI assistant threads plus service conversations where the user is the client. A separate contractor
 * messaging page handles the other side of those appointment threads.
 */
final class ChatController extends Controller
{
    public function index(Request $request): Factory|View
    {
        $user = $this->actor($request);
        $userId = (int) $user->id;
        $user->load('addresses');

        $threads = ChatThread::whereHas('participants', fn (Builder $q): Builder => $q->where('user_id', $userId))
            ->where(function (Builder $q) use ($userId): void {
                // AI threads the user owns while still in discovery (no appointment yet). Once an AI thread binds to an
                // appointment, it's only visible to the appointment's client, never to other participants.
                $q->where(function (Builder $sub) use ($userId): void {
                    $sub->where('is_ai_chat', true)
                        ->where(function (Builder $inner) use ($userId): void {
                            $inner->whereNull('appointment_id')
                                ->orWhereHas('appointment', fn (Builder $apptQ): Builder => $apptQ->where('user_id', $userId));
                        });
                })->orWhere(function (EloquentBuilder $sub) use ($userId): void {
                    $sub->where('is_ai_chat', false)
                        ->whereHas('appointment', fn (Builder $apptQ): Builder => $apptQ->where('user_id', $userId));
                });
            })
            // What the customer first asked names a conversation with the assistant.
            ->addSelect(['first_ask' => ChatMessage::select('content')->whereColumn('thread_id', 'chat_threads.id')->where('role', 'user')->oldest('id')->limit(1)])
            ->with([
                'messages' => fn (Builder $q): Builder => $q->where('role', '!=', 'system')->latest()->limit(1),
                'appointment:id,user_id,company_id,status,scheduled_at,price_min,price_max,price_range,listing_id,service_title',
                'appointment.company:id,name,logo_url',
                'appointment.listing:id,title',
            ])
            ->orderByDesc('updated_at')
            ->limit(80)
            ->get()
            ->map(fn (ChatThread $t): array => $this->mapThread($t));

        return view('web.portal.client.v2.chat', [
            'user' => $user,
            'threads' => $threads->values(),
        ]);
    }

    /**
     * An old address for the messages page: it leads to where each conversation
     * lives now, or to the chat.
     */
    public function messagesPage(Request $request, ?int $chatId = null): RedirectResponse
    {
        $thread = ($chatId ?? 0) !== 0
            ? ChatThread::whereKey($chatId)->whereHas('participants', fn (Builder $q): Builder => $q->where('user_id', $request->user()?->id))->first()
            : null;

        // Not permanent: where it goes depends on who opens it, and a browser keeps a 301 for everyone on it.
        return redirect($thread !== null ? $thread->linkFor($this->actor($request)) : url('/portal/chat'));
    }

    /**
     * @return array<string, mixed>
     */
    private function mapThread(ChatThread $thread): array
    {
        $last = $thread->messages->first();
        $appt = $thread->appointment;

        return [
            'id' => $thread->id,
            'is_ai_chat' => (bool) $thread->is_ai_chat,
            'appointment_id' => $thread->appointment_id,
            'chat_name' => $thread->is_ai_chat
                ? ((Typed::filled($appt?->display_service_title) ?? ChatText::title(Typed::stringOrNull($thread->getAttribute('first_ask')))))
                : ($appt?->company->name ?? 'Contractor'),
            'chat_type' => $thread->is_ai_chat ? 'ai' : 'contractor',
            'updated_at' => $thread->updated_at?->toIso8601String(),
            'last_message' => $last !== null ? ChatText::preview($last->content) : 'New conversation',
            'last_message_at' => $last?->created_at?->toIso8601String(),
            'appointment' => $appt !== null ? [
                'id' => $appt->id,
                'status' => $appt->status,
                'scheduled_at' => $appt->scheduled_at?->toIso8601String(),
                'service_type' => $appt->display_service_title,
                'provider_name' => $appt->company?->name,
                'provider_avatar' => $appt->company?->logo_url,
                'price_min' => $appt->price_min,
                'price_max' => $appt->price_max,
                'price_range' => $appt->price_range,
                'is_closed' => in_array($appt->status, ['completed', 'cancelled'], true),
            ] : null,
        ];
    }
}
