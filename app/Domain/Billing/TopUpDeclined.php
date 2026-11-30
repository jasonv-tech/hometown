<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use RuntimeException;

/** The bank declined the card on an automatic top-up; its invoice was voided, so nothing is owed. */
final class TopUpDeclined extends RuntimeException
{
    public function __construct(public readonly string $invoiceId, string $reason)
    {
        parent::__construct("Top-up {$invoiceId} declined: {$reason}");
    }
}
