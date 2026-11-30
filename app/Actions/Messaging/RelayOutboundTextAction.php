<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Domain\Messaging\PlainSms;
use App\Models\ChatThread;
use App\Models\SmsOptOut;
use App\Services\Telnyx\TelnyxService;

/** Texts the customer from the line: the pro's own reply, or a notice about their job, with pictures as */
final readonly class RelayOutboundTextAction
{
    /**
     * Texts the customer from the line: the pro's own reply, or a notice about their job, with pictures as
     * an MMS. The provider's message id, or null when nothing went out.
     *
     * @param  string[]  $mediaUrls  public picture URLs
     */
    public function execute(ChatThread $thread, string $text, array $mediaUrls = []): ?string
    {
        $plain = PlainSms::from($text);
        [$customer, $line] = $thread->textPair();
        if ($thread->origin_type !== 'sms' || ($plain === '' && $mediaUrls === []) || $customer === '' || SmsOptOut::covers($customer, $line)) {
            return null;
        }

        return resolve(TelnyxService::class)->send($customer, $plain === '[Image]' ? '' : $plain, $line !== '' ? $line : null, $mediaUrls);
    }
}
