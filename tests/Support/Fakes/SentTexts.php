<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

/**
 * Texts kept instead of sent, bound where the code resolves the Telnyx service.
 *
 * @api the code calls send() on whatever the container gives it for TelnyxService
 */
final class SentTexts
{
    /** @var list<array{to: string, text: string, from: string|null}> */
    public array $sent = [];

    /** @param  list<string>  $mediaUrls */
    public function send(string $to, string $text, ?string $from = null, array $mediaUrls = []): string
    {
        $this->sent[] = ['to' => $to, 'text' => $text, 'from' => $from];

        return 'fake-id';
    }
}
