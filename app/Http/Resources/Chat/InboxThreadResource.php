<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\User;
use App\Services\LeadCaptureService;

/** One row of the app's inbox: who it is with, the last thing said, what is unread, and the job it is about. */
final class InboxThreadResource
{
    /** @return array<string, mixed> */
    public static function of(ChatThread $thread, string $surface, int $readerId, InboxPrefetch $prefetch): array
    {
        $last = self::lastMessage($thread);
        $author = $last?->getRelationValue('user');
        $row = [
            'id' => $thread->id,
            // The thread's type (Homie owns it) and its state (Homie is answering now): the app needs both on every poll.
            'is_ai_chat' => $thread->is_ai_chat,
            'is_ai_active' => (bool) $thread->is_ai_active,
            // The inbox this row belongs to for this person, so the pro's and the customer's inboxes never mix.
            'surface' => $surface,
            'unread_count' => $prefetch->unread[$thread->id] ?? 0,
            'last_message' => $last?->content,
            'last_sender' => $author instanceof User && $author->first_name !== null ? $author->first_name : 'Assistant',
            'updated_at' => $thread->updated_at,
            'participants' => array_map(self::person(...), self::participants($thread)),
        ];
        $job = $thread->getRelationValue('appointment');
        if ($job instanceof Appointment) {
            $row = [...$row, ...InboxJobResource::of($thread, $job, $prefetch)];
        }

        return match ($thread->origin_type) {
            'dm' => [...$row, 'is_direct' => true, 'peer' => self::peerOf($thread, $readerId)],
            'sms' => [...$row, ...self::texting($thread, $prefetch, $job instanceof Appointment)],
            default => $row,
        };
    }

    /** @return array{id: int|null, first_name: string|null, last_name: string|null, profile_picture: string|null, name: string} */
    public static function person(?User $user): array
    {
        return [
            'id' => $user?->id,
            'first_name' => $user?->first_name,
            'last_name' => $user?->last_name,
            'profile_picture' => $user?->profile_picture,
            'name' => trim(($user->first_name ?? '').' '.($user->last_name ?? '')),
        ];
    }

    /** @return list<User|null> each participant's account, null for Homie */
    public static function participants(ChatThread $thread): array
    {
        $people = [];
        foreach (is_iterable($thread->getRelationValue('participants')) ? $thread->getRelationValue('participants') : [] as $participant) {
            $user = $participant instanceof ChatParticipant ? $participant->getRelationValue('user') : null;
            $people[] = $user instanceof User ? $user : null;
        }

        return $people;
    }

    /** @return array{id: int, name: string, profile_picture: string|null}|null the other person in a direct message */
    private static function peerOf(ChatThread $thread, int $readerId): ?array
    {
        foreach (self::participants($thread) as $user) {
            if ($user instanceof User && $user->id !== $readerId) {
                return ['id' => $user->id, 'name' => trim(($user->first_name ?? '').' '.($user->last_name ?? '')), 'profile_picture' => $user->profile_picture];
            }
        }

        return null;
    }

    /**
     * The texting customer, by name once captured and by phone until then; a lead with nothing booked yet reads as a
     * pending card with what Homie already knows, the same shape as a job so the app draws it with one widget.
     *
     * @return array<string, mixed>
     */
    private static function texting(ChatThread $thread, InboxPrefetch $prefetch, bool $booked): array
    {
        $phone = self::meta($thread, 'sms_customer_phone');
        $customer = $prefetch->smsCustomers[$thread->metaId('sms_customer_id')] ?? null;
        $name = $customer instanceof Customer ? trim(($customer->first_name ?? '').' '.($customer->last_name ?? '')) : '';
        $address = $customer instanceof Customer ? AddressLine::of($customer->getRelationValue('primaryAddress')) : null;
        $service = self::meta($thread, LeadCaptureService::META_SERVICE);
        $texting = [
            'channel' => 'sms',
            'customer' => ['id' => $customer?->id, 'name' => $name === '' ? null : $name, 'phone' => $phone, 'address' => $address],
            'peer' => ['id' => $customer?->id, 'name' => $name === '' ? ($phone ?? 'SMS customer') : $name, 'profile_picture' => null],
        ];
        if ($booked || ($name === '' && $service === null)) {
            return $texting;
        }

        return [...$texting, 'pending' => [
            'status' => 'pending',
            'client_name' => $name === '' ? null : $name,
            'address' => $address,
            'service_type' => $service,
            'price_range' => self::meta($thread, LeadCaptureService::META_PRICE_RANGE),
            'price_min' => self::meta($thread, LeadCaptureService::META_PRICE_MIN),
            'price_max' => self::meta($thread, LeadCaptureService::META_PRICE_MAX),
        ]];
    }

    /** The last real message: system rows drive Homie and are never shown. */
    private static function lastMessage(ChatThread $thread): ?ChatMessage
    {
        $messages = $thread->getRelationValue('messages');
        foreach (is_iterable($messages) ? $messages : [] as $message) {
            return $message instanceof ChatMessage ? $message : null;
        }

        return null;
    }

    private static function meta(ChatThread $thread, string $key): ?string
    {
        $value = $thread->metaText($key);

        return $value === '' || $value === '0' ? null : $value;
    }
}
