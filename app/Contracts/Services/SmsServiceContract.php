<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\SmsMessage;

interface SmsServiceContract
{
    /** @param  list<string>  $mediaUrls */
    public function send(
        string $to,
        string $body,
        ?int $companyId = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $mediaUrls = [],
    ): SmsMessage;
}
