<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ChatMessage;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\Date;

/** Who is speaking on a pro's text line, and what the pro has authority to book; the prompt and the booking code read the same answers. */
trait SpeaksForTheOwner
{
    /** How recently the pro must have written to the customer to count as coordinating the booking. */
    public const int COORDINATING_MINUTES = 120;

    /** Whether the message being answered is private; null outside a reply. */
    private static ?bool $answeringPrivately = null;

    /**
     * Runs one reply with the speaker of the message it answers: a message that arrives meanwhile does not change it.
     *
     * @template T
     *
     * @param  Closure():T  $reply
     * @return T
     */
    public static function answering(bool $private, Closure $reply): mixed
    {
        $outer = self::$answeringPrivately;
        self::$answeringPrivately = $private;
        try {
            return $reply();
        } finally {
            self::$answeringPrivately = $outer;
        }
    }

    /** The pro texting their own business line. */
    public function isOwnersOwnLine(): bool
    {
        return $this->origin_type === 'sms' && (bool) $this->getMeta('sms_is_self');
    }

    /** The turn being answered is a private instruction from the pro, which the customer cannot see. */
    public function isOwnerBriefing(): bool
    {
        return $this->origin_type === 'sms'
            && (self::$answeringPrivately ?? (bool) ChatMessage::query()->where('thread_id', $this->id)->latest('id')->value('is_internal'));
    }

    /** The pro is the one asking: no lead time and no working hours apply. */
    public function ownerHasAuthority(): bool
    {
        return $this->isOwnersOwnLine() || $this->isOwnerBriefing();
    }

    /**
     * The pro answered the customer here recently: a time agreed while they are in the conversation is their own
     * arrangement. Lines the pro sent before the customer wrote are an introduction that hands them to Homie, as in
     * RecordProTextAction, so the customer's minimum notice still holds.
     */
    public function ownerIsCoordinating(): bool
    {
        return $this->ownersRecentLines() !== [];
    }

    /**
     * The pro named this time to the customer while coordinating ("Sure. 12:30?"), so booking it inside the notice is
     * their arrangement. A time the customer picks on their own keeps the notice (Rosa, 6-nov: she asked for Monday).
     */
    public function ownerProposed(CarbonInterface $start): bool
    {
        $local = $start->copy()->setTimezone(Timezone::BUSINESS);
        $hour = $local->format('g');
        $clock = $local->minute === 0
            ? '/\b'.$hour.'(:00)?\s*(am|a\.m|pm|p\.m|o\'?clock)|\b'.$hour.':00\b'.($local->hour === 12 ? '|\bnoon\b' : '').'/i'
            : '/\b'.$hour.':?'.$local->format('i').'\b/';

        foreach ($this->ownersRecentLines() as $line) {
            if (preg_match($clock, $line) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * What the pro texted the customer in the last two hours, after the customer wrote.
     *
     * @return list<string>
     */
    private function ownersRecentLines(): array
    {
        if ($this->origin_type !== 'sms') {
            return [];
        }

        $recently = Date::now()->subMinutes(self::COORDINATING_MINUTES);
        $customerWrote = ChatMessage::query()->where('thread_id', $this->id)->where('role', 'user')->where('is_internal', false)
            ->where('created_at', '>=', $recently->copy()->subMinutes(self::COORDINATING_MINUTES))->orderBy('id')->value('id');

        return is_int($customerWrote)
            ? array_values(array_map('strval', ChatMessage::query()->where('thread_id', $this->id)->where('role', 'contractor')->where('is_internal', false)
                ->where('id', '>', $customerWrote)->where('created_at', '>=', $recently)->pluck('content')->all()))
            : [];
    }

    /** The pro's first name, or "the owner". */
    public function ownerFirstName(): string
    {
        $owner = User::query()->find(Typed::int($this->getMeta('sms_contractor_user_id')));

        return Typed::filled(trim((string) ($owner->first_name ?? ''))) ?? 'the owner';
    }
}
