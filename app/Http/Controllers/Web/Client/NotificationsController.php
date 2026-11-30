<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Invoice;
use App\Models\Notification;
use App\Support\ChatText;
use App\Support\Typed;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use LogicException;

final class NotificationsController extends Controller
{
    /** What happened to a job, for its notice's icon and title: "Cancelled: Gutter cleaning". */
    private const array JOB_EVENTS = [
        'new_service' => ['booked', 'Booked'],
        'accepted' => ['booked', 'Confirmed'],
        'rescheduled' => ['moved', 'Moved'],
        'pro_changed' => ['pro', 'New pro'],
        'cancelled' => ['cancelled', 'Cancelled'],
        'booking_declined' => ['declined', 'Declined'],
        'en_route' => ['on_the_way', 'On the way'],
        'work_started' => ['started', 'Started'],
        'work_complete' => ['done', 'Done'],
        'day_before_reminder' => ['reminder', 'Tomorrow'],
        'hour_before_reminder' => ['reminder', 'In about an hour'],
        'review_reminder' => ['review', 'Rate it'],
    ];

    public function index(Request $request): Factory|View
    {
        $userId = (int) $request->user()?->id;

        $items = Notification::where('receiver_id', $userId)
            ->with(['sender:id,first_name,last_name', 'sender.company:id,owner_id,name'])
            ->orderByDesc('sent_at')
            ->orderByDesc('created_at')
            ->limit(120)
            ->get();

        $notifications = $this->described($items);

        $stats = [
            'unread' => Notification::where('receiver_id', $userId)->where('is_read', false)->count(),
            'total' => Notification::where('receiver_id', $userId)->count(),
        ];

        return view('web.portal.client.v2.notifications', ['notifications' => $notifications, 'stats' => $stats]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $userId = (int) $request->user()?->id;
        Notification::where('id', Typed::int($id))
            ->where('receiver_id', $userId)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $userId = (int) $request->user()?->id;
        Notification::where('receiver_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    /**
     * Each notification with the job or conversation it is about.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Notification>  $items
     * @return Collection<int, array{id: int<0, max>, type: string, kind: string|null, title: string|null, message: string|null, link: string|null, is_read: bool, sent_at: string|null}>
     */
    private function described(\Illuminate\Database\Eloquent\Collection $items): Collection
    {
        // A chat notification points at a message: its link is the message's conversation.
        $messages = ChatMessage::whereIn('id', $items->where('notifiable_type', 'chat_message')->pluck('notifiable_id'))
            ->get(['id', 'thread_id', 'content', 'metadata'])
            ->keyBy('id');
        $threads = $messages->pluck('thread_id', 'id')->mapWithKeys(static fn (mixed $thread, int|string $message): array => [(int) $message => Typed::int($thread)]);
        // The job each conversation is about, so a list of replies from Homie says which is which.
        $jobs = ChatThread::whereIn('id', $threads->unique()->values())
            ->with(['appointment:id,service_title,listing_id', 'appointment.listing:id,title'])
            ->get(['id', 'appointment_id'])
            ->mapWithKeys(fn (ChatThread $t): array => [$t->id => $t->appointment?->display_service_title]);

        // A job's own notices name the job, as they stand now.
        $appointments = Appointment::whereIn('id', $items->where('notifiable_type', Appointment::class)->pluck('notifiable_id'))
            ->with('listing:id,title')
            ->get(['id', 'service_title', 'listing_id', 'status', 'cancellation_reason'])
            ->keyBy('id');

        return $items->map(function (Notification $n) use ($messages, $threads, $jobs, $appointments): array {
            [$kind, $title] = match (true) {
                $n->notifiable_type === 'chat_message' => $this->chatTitle($n, $messages[$n->notifiable_id] ?? null, $jobs[$threads[$n->notifiable_id] ?? 0] ?? null),
                $n->notifiable_type === Appointment::class && $n->event !== null && isset(self::JOB_EVENTS[$n->event]) => $this->jobTitle($n->event, $appointments[$n->notifiable_id] ?? null),
                default => [null, null],
            };

            return [
                'id' => $n->id,
                'type' => $n->type,
                // What the message brought, for the icon: price, openings, booked, cancelled or message.
                'kind' => $kind,
                'title' => $title,
                // Chat text is markdown for the chat; here it is one plain line.
                'message' => $n->notifiable_type === 'chat_message' ? $this->preview($n->message, $kind) : $n->message,
                'link' => $this->linkFor($n, $threads),
                'is_read' => (bool) $n->is_read,
                'sent_at' => $n->sent_at?->toIso8601String() ?? $n->created_at?->toIso8601String(),
            ];
        });
    }

    /**
     * One plain line of the message. A price notice is the sentence with the price: from the top, the line ran out on
     * who the pro is before it got there. A line break ends a sentence, and so do.. and ? before a space and the next
     * one's start, so "4.5 hours" and "$1,234.50" don't.
     */
    private function preview(?string $message, ?string $kind): string
    {
        $text = (string) $message;
        if ($kind === 'price') {
            $sentences = str($text)->split('/\n+|(?<=[.!?])\s+(?=[*_"“(]*[\p{Lu}\d$])/u')->all();
            $text = collect($sentences)->first(fn (string $sentence): bool => preg_match('/\$\d/', $sentence) === 1) ?? $text;
        }

        return ChatText::preview($text, 160);
    }

    /**
     * What the message brought, for which job, one way for all of them: "Price: Gutter cleaning", "Openings: Gutter
     * cleaning", "Booked: Gutter cleaning". Any other message names who wrote and the job: "Homie · Gutter cleaning".
     *
     * @return array{0: string, 1: string} [kind, title]
     */
    private function chatTitle(Notification $n, ?ChatMessage $message, ?string $job): array
    {
        $meta = $message instanceof ChatMessage ? (array) $message->metadata : [];
        $state = (array) ($meta['ai_result'] ?? []);
        $job = Typed::filled($job) ?? (is_string($state['service_hint'] ?? null) ? trim($state['service_hint']) : '');
        $job = Str::limit($job, 48, '…', preserveWords: true);

        $content = ChatText::preview($message?->content, 2000);

        // What the reply says, read from the reply itself: the state a model keeps can carry an older price.
        $kind = match (true) {
            Typed::given($state['cancel_confirmed'] ?? null) => 'cancelled',
            Typed::given($meta['appointment_confirmed'] ?? null) => 'booked',
            preg_match('/\$\d[\d,]*/', $content) === 1 => 'price',
            preg_match('/\b\d{1,2}:\d{2}\s?[AP]M\b/i', $content) === 1 => 'openings',
            default => 'message',
        };
        $job = Str::ucfirst($job);

        if ($kind !== 'message') {
            $event = ['cancelled' => 'Cancelled', 'booked' => 'Booked', 'price' => 'Price', 'openings' => 'Openings'][$kind];

            return [$kind, $job !== '' ? "{$event}: {$job}" : $event];
        }

        $who = $n->sender?->nameAsSender() ?? 'Homie';

        return [$kind, $job !== '' ? "{$who} · {$job}" : $who];
    }

    /** @return array{0: string, 1: string} [kind, title], "Done: Gutter cleaning" */
    private function jobTitle(string $event, ?Appointment $job): array
    {
        [$kind, $label] = self::JOB_EVENTS[$event] ?? throw new LogicException("No title for the job event {$event}.");
        // A visit that didn't happen was taken off the calendar, as its email says: it wasn't cancelled.
        if ($event === 'cancelled' && ($job?->didNotHappen() === true)) {
            $label = 'Off the calendar';
        }

        $service = Str::ucfirst(Str::limit((string) $job?->display_service_title, 48, '…', preserveWords: true));

        return [$kind, $service !== '' ? "{$label}: {$service}" : $label];
    }

    /** @param Collection<int, int> $threads thread id by message id */
    private function linkFor(Notification $n, Collection $threads): ?string
    {
        $id = $n->notifiable_id;
        if ((($id ?? 0) === 0)) {
            return null;
        }

        return match ($n->notifiable_type) {
            'chat_message' => isset($threads[$id]) ? '/portal/chat/'.$threads[$id] : null,
            'appointment', Appointment::class => '/portal/client/appointments/'.$id,
            'invoice', Invoice::class => '/portal/client/invoices/'.$id,
            'chat_thread', ChatThread::class => '/portal/chat/'.$id,
            default => null,
        };
    }
}
