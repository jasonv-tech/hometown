<?php

declare(strict_types=1);

namespace App\Jobs\Concerns;

use App\Support\Ai\AiContext;

/**
 * For jobs that call the model: says who the calls are for, since a worker has no authenticated user to read it from.
 * Call it at the top of `handle()`. The trace id is not set here. The job already carries the id of the request that
 * queued it (see `AiContext`), and replacing it would cut that link.
 */
trait SetsAiContext
{
    protected function setAiContext(?int $userId = null, ?int $chatThreadId = null, ?int $companyId = null): AiContext
    {
        return resolve(AiContext::class)
            ->setUserId($userId)
            ->setChatThreadId($chatThreadId)
            ->setCompanyId($companyId);
    }
}
