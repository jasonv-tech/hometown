<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\EmailMessage;

interface EmailProviderContract
{
    /** @param  array<string, string>  $headers */
    public function send(
        string $to,
        string $subject,
        string $htmlBody,
        ?string $from = null,
        ?int $companyId = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        /** Extra message headers, such as List-Unsubscribe. */
        array $headers = [],
    ): EmailMessage;

    /** @param  array<string, mixed>  $payload */
    public function handleWebhook(array $payload): void;
}
