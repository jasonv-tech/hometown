<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Support\ChatText;
use App\Support\Typed;
use Illuminate\Support\Collection;

/** A conversation as the pro's messages page lists it: who it is with, its job, the last word and whether Homie answers. */
final readonly class ProConversationCard
{
    /**
     * @param  Collection<int, Customer>  $customers  the texting customers, by id
     * @param  Collection<string, int>  $textsOff  numbers that texted STOP to the line
     */
    private function __construct(private User $pro, private Collection $customers, private Collection $textsOff) {}

    /**
     * @param  Collection<int, ChatThread>  $threads  with the relations the page loads
     * @return Collection<int, array<string, mixed>>
     */
    public static function list(Collection $threads, User $pro): Collection
    {
        // Read from the metadata already loaded, not one query per conversation.
        $customerIds = $threads->map(static fn (ChatThread $thread): int => Typed::int(self::meta($thread, 'sms_customer_id')))->filter()->values();
        $customers = Customer::query()->whereIn('id', $customerIds)->get(['id', 'first_name', 'last_name', 'email', 'phone_e164'])->keyBy('id');
        $cards = new self($pro, $customers->toBase(), SmsOptOut::amongThreads($threads->filter(static fn (ChatThread $thread): bool => $thread->origin_type === 'sms')));

        return $threads->map($cards->card(...))->values();
    }

    /**
     * One message, with the side it belongs on: the business (the pro, or Homie answering for them) or the customer.
     * A STOP or START is marked, so the page can say what it did.
     *
     * @return array{id: int, content: string, user_id: int|null, side: string, author: string|null, keyword: string|null, created_at: string|null}
     */
    public static function message(ChatMessage $message, User $reader): array
    {
        return [
            'id' => $message->id,
            'content' => $message->content,
            'user_id' => $message->user_id,
            'side' => $message->isFromTheBusiness($reader->id) ? 'business' : 'customer',
            'author' => $message->role === 'assistant' ? 'Homie' : null,
            'keyword' => Typed::filled($message->metadata['keyword'] ?? null),
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function card(ChatThread $thread): array
    {
        $bySms = $thread->origin_type === 'sms';
        [$phone, $line] = $bySms ? $thread->textPair() : ['', ''];
        $optedOut = $phone !== '' && $this->textsOff->has($phone.'|'.$line);
        // Homie answers a text conversation until the pro takes it over, while the pro has Workforce.
        $homieAnswers = $bySms && $this->pro->may('sms.compose');
        $lastMessage = $thread->lastWord;

        return [
            'id' => $thread->id,
            'channel' => $bySms ? 'sms' : 'portal',
            'ai_answering' => $homieAnswers && ! $optedOut && $thread->is_ai_active !== false,
            'homie_available' => $homieAnswers,
            'texts_off' => $optedOut,
            'unread' => Typed::int($thread->getAttribute('unread')) === 1,
            'client' => $bySms ? $this->texter($thread, $phone) : $this->booker($thread),
            'appointment' => $thread->appointment instanceof Appointment ? $this->job($thread->appointment) : null,
            'last_message' => $lastMessage instanceof ChatMessage ? [
                // One plain line: Homie writes markdown, and the list showed its asterisks.
                'content' => ChatText::preview($lastMessage->content),
                'created_at' => $lastMessage->created_at?->toIso8601String(),
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    private function texter(ChatThread $thread, string $phone): array
    {
        $customer = $this->customers->get(Typed::int(self::meta($thread, 'sms_customer_id')));

        return [
            'id' => null,
            'first_name' => Typed::filled($customer?->first_name),
            'last_name' => Typed::filled($customer?->last_name),
            'email' => $customer?->email,
            'phone' => $phone !== '' ? $phone : $customer?->phone_e164,
            'profile_picture' => null,
        ];
    }

    /** @return array<string, mixed>|null */
    private function booker(ChatThread $thread): ?array
    {
        // The customer is the one who booked; a teammate or an admin can be in the thread too.
        $appointment = $thread->appointment;
        $person = ($appointment instanceof Appointment && ! $appointment->isFiledUnderThePro() ? $appointment->user : null)
            ?? $thread->participants->firstWhere('user_id', '!=', $this->pro->id)?->user;

        return $person instanceof User ? [
            'id' => $person->id,
            'first_name' => $person->first_name,
            'last_name' => $person->last_name,
            'email' => $person->email,
            'phone' => null,
            // Stored as "avatars/…jpg": sent as is, the page asked for it under /portal/contractor and got a 404.
            'profile_picture' => $person->avatar_url,
        ] : null;
    }

    /** @return array<string, mixed> */
    private function job(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'title' => $appointment->display_service_title,
            'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
            'status' => $appointment->status,
            // Booked and still ahead, by the server's rule (Appointment::isComingUp).
            'coming_up' => $appointment->isComingUp(),
        ];
    }

    private static function meta(ChatThread $thread, string $key): mixed
    {
        return $thread->metas->firstWhere('key', $key)?->value;
    }
}
