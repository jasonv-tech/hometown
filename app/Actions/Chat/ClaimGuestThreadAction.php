<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Ai\ConversationAssistantContract;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * A visitor who signs up keeps the conversation they had as a guest: it becomes theirs, with the price they were shown
 * (ChatThread::pricingTrace), their messages and the address they gave as their home. A booking that was waiting for
 * the account goes on.
 */
final readonly class ClaimGuestThreadAction
{
    public function __construct(private ConversationAssistantContract $assistant) {}

    /** Whether the booking it held is ready to confirm. */
    public function execute(ChatThread $thread, User $user): bool
    {
        return DB::transaction(function () use ($thread, $user): bool {
            $thread->setMeta(ChatThread::META_PRICING_TRACE, $thread->session_id);
            $thread->update(['session_id' => null, 'is_guest' => false, 'migrated_at' => Date::now()]);
            ChatParticipant::query()->firstOrCreate(['thread_id' => $thread->id, 'user_id' => $user->id]);
            ChatMessage::query()->where('thread_id', $thread->id)->where('role', 'user')->whereNull('user_id')->update(['user_id' => $user->id]);

            // What the deferred booking kept from the conversation.
            $context = data_get($thread->messages()->where('role', 'system')->where('content', 'SYSTEM EVENT: Context sync')->orderByDesc('id')->first()?->metadata, 'tool_context');
            if (! $user->defaultAddress()->exists()) {
                $this->keepTheirHome($user, $thread, data_get($context, 'address'));
            }

            $ready = ! in_array(data_get($context, 'booking_ready'), [null, false, 0, '', '0', []], true);
            if ($ready) {
                $this->assistant->guestThreadReadyToBook($thread);
            }

            return $ready;
        });
    }

    /** The full address when the booking kept one; otherwise the ZIP the conversation gave, when it gave one. */
    private function keepTheirHome(User $user, ChatThread $thread, mixed $address): void
    {
        $street = trim(Typed::string(data_get($address, 'street')).' '.Typed::string(data_get($address, 'number')));
        $line1 = Typed::filled($street) ?? Typed::filled(data_get($address, 'address_line'));
        $zip = Typed::filled(data_get($address, 'zipcode')) ?? $this->zipFrom($thread);
        if ($line1 === null && $zip === null) {
            return;
        }

        $user->addresses()->create([
            'label' => 'Home',
            'line1' => $line1,
            'city' => $line1 !== null ? data_get($address, 'city') : null,
            'state' => $line1 !== null ? data_get($address, 'state') : null,
            'country' => $line1 !== null ? (Typed::filled(data_get($address, 'country')) ?? 'USA') : 'USA',
            'zipcode' => $zip,
            'is_default' => true,
        ]);
    }

    /** The ZIP of the early availability check, or of the address the assistant last read. */
    private function zipFrom(ChatThread $thread): ?string
    {
        $early = $thread->messages()->where('role', 'system')->where('content', 'SYSTEM EVENT: Early availability check')->first();
        $zip = Typed::filled(data_get($early?->metadata, 'early_availability.zip'));
        if ($zip !== null) {
            return $zip;
        }

        $lastAnswer = $thread->messages()->where('role', 'assistant')->orderByDesc('id')->first();

        return Typed::filled(data_get($lastAnswer?->metadata, 'ai_result.normalized_address.zipcode'));
    }
}
