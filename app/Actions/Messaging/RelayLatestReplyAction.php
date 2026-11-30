<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Domain\Messaging\PlainSms;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\SmsOptOut;
use App\Services\Telnyx\TelnyxService;

/** After the assistant answered on a text conversation, texts the reply from the same line. A reply is */
final readonly class RelayLatestReplyAction
{
    /**
     * After the assistant answered on a text conversation, texts the reply from the same line. A reply is
     * texted once: GenerateAiReply can run again for one answer, and each run would send it again.
     */
    public function execute(ChatThread $thread, TelnyxService $telnyx): void
    {
        [$customer, $line] = $thread->textPair();
        if ($thread->origin_type !== 'sms' || ! (bool) ($thread->is_ai_active ?? true) || $customer === '' || SmsOptOut::covers($customer, $line)) {
            return;
        }

        // An answer to the pro's private word is addressed to the pro and never reaches the customer.
        $reply = ChatMessage::query()->where('thread_id', $thread->id)->where('role', 'assistant')->customerVisible()->latest('id')->first();
        $plain = $reply === null ? '' : PlainSms::from((string) $reply->content);
        if ($reply === null || $plain === '' || $reply->id <= $thread->metaId('sms_relayed_message_id')) {
            return;
        }

        $thread->setMeta('sms_relayed_message_id', (string) $reply->id);
        $telnyx->send($customer, $plain, $line !== '' ? $line : null);
    }
}
