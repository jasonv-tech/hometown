<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\User;
use App\Support\ChatText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The web chat's list: a client's assistant chats still looking for a pro and the chats with their pros; a pro's chats about
 * the jobs of their business. Work under way comes first, then today's jobs, then what is ahead, and closed jobs last.
 */
final readonly class ListPortalChatsAction
{
    private const array CLOSED = ['completed', 'cancelled'];

    private const array UNDER_WAY = ['in_progress', 'arrived', 'on_route'];

    /** @return Collection<int, ChatThread> the latest 50, each with its name, preview and job */
    public function execute(User $user): Collection
    {
        $asContractor = $user->active_profile === 'contractor' && $user->company !== null;
        $chats = $this->visibleTo($user)->latest('updated_at')->limit(50)->get();
        foreach ($chats as $chat) {
            $this->describe($chat, $asContractor);
        }

        return $chats->sortByDesc(fn (ChatThread $chat): array => $this->priority($chat))->values();
    }

    /** @return Builder<ChatThread> */
    private function visibleTo(User $user): Builder
    {
        $companyId = $user->company?->id;
        $query = ChatThread::query()->whereHas('participants', static fn (Builder $participants): \Illuminate\Contracts\Database\Query\Builder => $participants->where('user_id', $user->id));
        if ($user->active_profile === 'contractor' && $companyId !== null) {
            $query->where('is_ai_chat', false)->whereHas('appointment', static fn (Builder $job): \Illuminate\Contracts\Database\Query\Builder => $job->where('company_id', $companyId));
        } else {
            $query->where(static fn (Builder $either): \Illuminate\Contracts\Database\Query\Builder => $either
                ->where(static fn (Builder $searching): \Illuminate\Contracts\Database\Query\Builder => $searching->where('is_ai_chat', true)->whereNull('appointment_id'))
                ->orWhere(static fn (Builder $withPro): \Illuminate\Contracts\Database\Query\Builder => $withPro->where('is_ai_chat', false)->whereHas('appointment', static fn (Builder $job): \Illuminate\Contracts\Database\Query\Builder => $job->where('user_id', $user->id))));
        }

        // What the customer first asked names a conversation with the assistant.
        $query->addSelect(['first_ask' => ChatMessage::query()->select('content')->whereColumn('thread_id', 'chat_threads.id')->where('role', 'user')->oldest('id')->limit(1)]);

        return $query->with([
            // The preview is the last thing a person or the assistant said, never a system note.
            'messages' => static function (Relation $messages): void {
                $messages->getBaseQuery()->where('role', '!=', 'system')->latest()->limit(1);
            },
            'metas',
            'participants.user:id,first_name,last_name,profile_picture',
            'appointment:id,user_id,company_id,customer_id,status,scheduled_at,price_min,price_max,price_range,listing_id,service_title,service_address',
            'appointment.user:id,first_name,last_name',
            'appointment.user.defaultAddress',
            'appointment.company:id,name,logo_url',
            'appointment.listing:id,title',
        ]);
    }

    private function describe(ChatThread $chat, bool $asContractor): void
    {
        $firstAsk = $chat->getAttribute('first_ask');
        $last = $chat->messages->first();
        $chat->setAttribute('chat_name', $chat->nameFor($asContractor, is_string($firstAsk) ? $firstAsk : null));
        $chat->setAttribute('chat_type', $chat->is_ai_chat ? 'ai' : ($asContractor ? 'client' : 'contractor'));
        $chat->setAttribute('last_message', $last instanceof ChatMessage ? ChatText::preview($last->content) : 'No messages yet');
        $chat->setAttribute('last_message_time', $last instanceof ChatMessage ? $last->created_at : $chat->created_at);

        $job = $chat->appointment;
        if ($job instanceof Appointment) {
            $chat->setAttribute('appointment_data', $this->job($chat, $job));
        }
    }

    /** @return array<string, mixed> */
    private function job(ChatThread $chat, Appointment $job): array
    {
        $texter = null;
        if ($chat->origin_type === 'sms' && $chat->metaText('sms_customer_id') !== '') {
            $texter = Customer::query()->with('primaryAddress')->find((int) $chat->metaText('sms_customer_id'));
        }

        $booker = $job->user;
        $client = $texter instanceof Customer ? $texter->first_name.' '.$texter->last_name : ($booker instanceof User ? $booker->first_name.' '.$booker->last_name : '');
        $address = $texter instanceof Customer ? $texter->getRelationValue('primaryAddress') : $job->user?->defaultAddress;

        return [
            'id' => $job->id, 'status' => $job->status, 'scheduled_at' => $job->scheduled_at, 'client_name' => trim($client),
            'address' => $job->service_address !== null && $job->service_address !== '' ? $job->service_address : $this->line($address),
            'provider_name' => $job->company?->name, 'provider_avatar' => $job->company?->logo_url, 'service_type' => $job->display_service_title,
            'price_min' => $job->price_min, 'price_max' => $job->price_max, 'price_range' => $job->price_range,
            'is_closed' => in_array($job->status, self::CLOSED, true),
            // An assistant chat that booked the job leads to the conversation with the pro.
            'contractor_thread_id' => $chat->is_ai_chat ? ChatThread::query()->where('appointment_id', $job->id)->where('is_ai_chat', false)->value('id') : null,
        ];
    }

    private function line(mixed $address): ?string
    {
        return $address instanceof Address ? implode(', ', array_filter([$address->line1, $address->city, $address->state, $address->zipcode], static fn (?string $part): bool => $part !== null && $part !== '')) : null;
    }

    /** @return array{int, int} work under way first, then today's or overdue jobs, then later ones, and closed jobs last */
    private function priority(ChatThread $chat): array
    {
        $when = $chat->updated_at?->getTimestamp() ?? 0;
        $job = $chat->appointment;
        if (! $job instanceof Appointment || ($chat->is_ai_chat && $chat->appointment_id === null)) {
            return [0, $when];
        }

        return [match (true) {
            in_array($job->status, self::CLOSED, true) => -1,
            in_array($job->status, self::UNDER_WAY, true) => 3,
            $job->status === 'scheduled' && $job->scheduled_at !== null => CarbonImmutable::instance($job->scheduled_at)->diffInHours(now(), false) >= -24 ? 2 : 1,
            default => 0,
        }, $when];
    }
}
