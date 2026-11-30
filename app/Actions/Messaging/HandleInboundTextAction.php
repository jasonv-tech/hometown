<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Contracts\Messaging\AiReplyQueueContract;
use App\Domain\Messaging\TextLanguage;
use App\Models\AppPhoneSetting;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Notifications\ProTextAlerts;
use App\Support\TextLine;

/** A text or picture message from a customer, filed in its conversation; Homie answers it while the */
final readonly class HandleInboundTextAction
{
    public function __construct(
        private OpenInboundConversationAction $openInboundConversationAction,
        private AiReplyQueueContract $aiReplies, private ProTextAlerts $alerts, ) {}

    /**
     * A text or picture message from a customer, filed in its conversation; Homie answers it while the
     * pro has Workforce, has not taken the conversation over and the customer has not turned texts off.
     *
     * @param  string[]  $imageUrls  public URLs of the pictures the customer sent
     */
    public function execute(string $from, string $to, string $text, array $imageUrls = []): void
    {
        if ($from === '' || ($text === '' && $imageUrls === [])) {
            return;
        }

        $from = TextLine::e164($from);
        $to = TextLine::e164($to);
        $owner = $this->lineOwner($to);
        $isSelf = $this->ownerTexting($owner, $from);
        $thread = $this->openInboundConversationAction->execute($from, $to, $owner, $isSelf);
        $message = $this->file($thread, $from, $text, $imageUrls);
        $homieAnswers = (bool) ($thread->is_ai_active ?? true) && ($owner?->may('sms.compose') ?? true) && ! SmsOptOut::covers($from, $to);
        if (! $isSelf) {
            $this->alerts->textArrived($thread, $message, $from, $text, array_values($imageUrls), $homieAnswers);
        }

        if ($homieAnswers) {
            $this->aiReplies->queue($thread->id, $message->toArray(), $this->languageOf($thread, $text));
        }
    }

    /** The pro texting their own line, which puts the conversation in owner mode. */
    private function ownerTexting(?User $owner, string $from): bool
    {
        return $owner instanceof User && is_string($owner->phone) && TextLine::e164($owner->phone) === $from;
    }

    /** @param string[] $imageUrls */
    private function file(ChatThread $thread, string $from, string $text, array $imageUrls): ChatMessage
    {
        $metadata = ['channel' => 'sms', 'from' => $from];
        if ($imageUrls !== []) {
            $metadata['image_urls'] = $imageUrls;
        }

        return ChatMessage::query()->create(['thread_id' => $thread->id, 'user_id' => null, 'role' => 'user', 'content' => $text !== '' ? $text : '[Image]', 'metadata' => $metadata]);
    }

    private function lineOwner(string $line): ?User
    {
        $setting = AppPhoneSetting::query()->where('telnyx_number', $line)->first();

        return $setting === null ? null : User::query()->find($setting->user_id);
    }

    /** Spanish or English, guessed from the first text with words and kept for the conversation. */
    private function languageOf(ChatThread $thread, string $text): string
    {
        $language = $thread->metaText('sms_language');
        if ($language === '') {
            $language = TextLanguage::guess($text);
            $thread->setMeta('sms_language', $language);
        }

        return $language;
    }
}
