<?php

declare(strict_types=1);

namespace App\Jobs\Platform;

use RuntimeException;

/** Stripe did not take the Records count of some tenants; the job is retried and the team told if it gives up. */
final class RecordsMeterNotSent extends RuntimeException
{
    /** @param list<string> $tenants their public ids */
    public function __construct(array $tenants)
    {
        parent::__construct('Records meter not sent for '.implode(', ', $tenants).'.');
    }
}
