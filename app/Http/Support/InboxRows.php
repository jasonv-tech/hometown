<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\User;
use App\Notifications\Copy\NotificationRoute;
use App\Support\Phone;
use App\Support\Typed;
use Illuminate\Support\Collection;

/**
 * The bell and the app's inbox: each row with a title and a body in the reader's language (the stored message is
 * already in it), an icon, the app's route and the same place on the web for the reader's own portal.
 */
final readonly class InboxRows
{
    /**
     * @param  array<int, string|null>  $links  web address by notification id
     * @param  array<int, string|null>  $texters  who texted the pro's line, by notification id
     */
    private function __construct(private bool $es, private array $links, private array $texters) {}

    /**
     * @param  Collection<int, Notification>  $rows
     * @return list<array<string, mixed>>
     */
    public static function for(Collection $rows, User $reader): array
    {
        $inbox = new self(str_starts_with(Typed::string($reader->language, 'en'), 'es'), self::webLinks($rows, $reader), self::texters($rows));

        return array_values($rows->map($inbox->row(...))->all());
    }

    /** @return array<string, mixed> */
    private function row(Notification $n): array
    {
        return [
            'id' => $n->id,
            'title' => $this->title($n),
            // The stored message, or one made for it, so the app never shows a raw type code.
            'message' => Typed::filled($n->message) ?? $this->body($n),
            'icon' => $this->icon($n->type),
            'date' => ($n->sent_at ?? $n->created_at)?->toIso8601String(),
            'read' => $n->is_read,
            'type' => $n->type,
            'route' => NotificationRoute::for($n),
            'url' => $this->links[$n->id] ?? null,
            'sender' => $n->sender instanceof User ? ['name' => $n->sender->nameAsSender(), 'avatar' => $n->sender->profile_picture] : null,
            'appointment_id' => $n->notifiable_type === Appointment::class ? $n->notifiable_id : null,
            'chatroom_id' => $n->notifiable_type === ChatThread::class ? $n->notifiable_id : null,
        ];
    }

    private function title(Notification $n): string
    {
        if (array_key_exists($n->id, $this->texters)) {
            return $this->textTitle($n, $this->texters[$n->id] ?? ($this->es ? 'un cliente' : 'a customer'));
        }

        return match ($n->type) {
            'appointment' => $this->es ? 'Actualización de cita' : 'Appointment update',
            'invoice' => $this->es ? 'Actualización de factura' : 'Invoice update',
            'deposit' => $this->es ? 'Pago recibido' : 'Payment received',
            'chat_message_received', 'chat' => $this->messageTitle(Typed::filled($n->sender?->nameAsSender())),
            'job_referral_received' => $this->es ? 'Nuevo trabajo referido' : 'New job referral',
            'first_in_trade_city' => $this->es ? 'Eres el primero en tu oficio' : "You're first in your trade",
            default => 'Hometown Workforce',
        };
    }

    private function textTitle(Notification $n, string $who): string
    {
        if ($n->event === 'texts_off') {
            return ucfirst($who).($this->es ? ' desactivó los mensajes' : ' turned off texts');
        }

        return $this->es ? "Mensaje de texto de {$who}" : "New text from {$who}";
    }

    private function messageTitle(?string $sender): string
    {
        if ($sender === null) {
            return $this->es ? 'Nuevo mensaje' : 'New message';
        }

        return $this->es ? "Nuevo mensaje de {$sender}" : "New message from {$sender}";
    }

    private function body(Notification $n): string
    {
        return match ($n->type) {
            'appointment' => $this->es ? 'Toca para ver la cita.' : 'Tap to view the appointment.',
            'invoice' => $this->es ? 'Toca para ver la factura.' : 'Tap to view the invoice.',
            'deposit' => $this->es ? 'Se recibió un pago.' : 'A payment was received.',
            'chat_message_received', 'chat' => $this->es ? 'Toca para abrir la conversación.' : 'Tap to open the conversation.',
            'job_referral_received' => $this->es ? 'Un pro te refirió un trabajo.' : 'A pro referred a job to you.',
            'first_in_trade_city' => $this->es ? 'Sé el primer pro que ven los clientes en tu zona.' : 'Be the first pro clients see in your area.',
            default => '',
        };
    }

    private function icon(?string $type): string
    {
        return match (strtolower($type ?? '')) {
            'appointment' => 'event',
            'chat', 'chat_message_received' => 'chat',
            'invoice', 'deposit', 'payment' => 'credit_card',
            'job_referral_received', 'service' => 'home_repair_service',
            'system' => 'info',
            'warning' => 'warning',
            default => 'notifications',
        };
    }

    /**
     * Web links for a page of notifications, in a few queries: the messages, their threads and the appointments.
     *
     * @param  Collection<int, Notification>  $rows  the page of notifications
     * @return array<int, string|null> each row's link by notification id
     */
    private static function webLinks(Collection $rows, User $reader): array
    {
        $isAppointment = static fn (Notification $n): bool => in_array($n->notifiable_type, [Appointment::class, 'appointment'], true);
        $threadOfMessage = ChatMessage::query()->whereIn('id', $rows->where('notifiable_type', 'chat_message')->pluck('notifiable_id'))->pluck('thread_id', 'id');
        $threads = ChatThread::query()->with('appointment.company:id,owner_id')
            ->whereIn('id', $threadOfMessage->values()->merge($rows->where('notifiable_type', ChatThread::class)->pluck('notifiable_id'))->unique())
            ->get()->keyBy('id');
        $appointments = Appointment::query()->with('company:id,owner_id')->whereIn('id', $rows->filter($isAppointment)->pluck('notifiable_id'))->get()->keyBy('id');
        $readerIsTeam = $reader->isAdmin();

        $links = [];
        foreach ($rows as $n) {
            $threadId = Typed::int(match ($n->notifiable_type) {
                'chat_message' => $threadOfMessage->get($n->notifiable_id ?? 0),
                ChatThread::class => $n->notifiable_id,
                default => null,
            });
            $thread = $threads->get($threadId);
            $appointment = $isAppointment($n) ? $appointments->get($n->notifiable_id ?? 0) : null;
            $links[$n->id] = match (true) {
                $thread instanceof ChatThread => $thread->linkFor($reader, $readerIsTeam),
                $appointment instanceof Appointment => $appointment->linkFor($reader, readerIsTeam: $readerIsTeam),
                default => null,
            };
        }

        return $links;
    }

    /**
     * The people who texted the pro's line, for the rows about their texts: their name on the pro's customer record,
     * or the number they texted from, or null when nobody kept it.
     *
     * @param  Collection<int, Notification>  $rows  the page, of which only the text rows are read
     * @return array<int, string|null> who texted, by notification id
     */
    private static function texters(Collection $rows): array
    {
        $texts = $rows->where('notifiable_type', 'chat_message')->whereNull('sender_id');
        if ($texts->isEmpty()) {
            return [];
        }

        $threads = [];
        foreach (ChatMessage::query()->with('thread.metas')->whereIn('id', $texts->pluck('notifiable_id'))->get() as $message) {
            if ($message->thread?->origin_type === 'sms') {
                $threads[$message->id] = $message->thread;
            }
        }

        $customerIds = array_values(array_map(static fn (ChatThread $thread): int => Typed::int($thread->getMeta('sms_customer_id')), $threads));
        $names = [];
        foreach (Customer::query()->whereIn('id', $customerIds)->get(['id', 'first_name', 'last_name']) as $customer) {
            $names[$customer->id] = trim("{$customer->first_name} {$customer->last_name}");
        }

        $texters = [];
        foreach ($texts as $n) {
            $thread = $threads[$n->notifiable_id ?? 0] ?? null;
            if ($thread instanceof ChatThread) {
                $texters[$n->id] = Typed::filled($names[Typed::int($thread->getMeta('sms_customer_id'))] ?? null) ?? Phone::readable(Typed::string($thread->getMeta('sms_customer_phone')));
            }
        }

        return $texters;
    }
}
