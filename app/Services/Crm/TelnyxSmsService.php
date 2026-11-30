<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Contracts\Services\SmsServiceContract;
use App\Enums\SmsDirection;
use App\Models\SmsMessage;
use App\Services\Telnyx\TelnyxService;
use Override;

class TelnyxSmsService implements SmsServiceContract
{
    public function __construct(private readonly TelnyxService $telnyx) {}

    #[Override]
    public function send(
        string $to,
        string $body,
        ?int $companyId = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $mediaUrls = [],
    ): SmsMessage {
        $providerId = $this->telnyx->send($to, $body, null, $mediaUrls);

        $meta = [
            'company_id' => $companyId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'media_urls' => $mediaUrls !== [] ? $mediaUrls : null,
        ];

        if ($providerId !== null) {
            $message = SmsMessage::where('provider_message_id', $providerId)
                ->latest('id')
                ->first();

            if ($message !== null) {
                $message->update($meta);

                return $message;
            }
        }

        return SmsMessage::create($meta + [
            'to' => $to,
            'from' => (string) config('services.telnyx.default_from'),
            'provider_message_id' => $providerId,
            'status' => $providerId !== null ? 'queued' : 'failed',
            'direction' => SmsDirection::Outbound->value,
            'body' => $body,
        ]);
    }
}
