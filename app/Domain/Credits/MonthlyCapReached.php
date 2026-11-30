<?php

declare(strict_types=1);

namespace App\Domain\Credits;

use DateTimeInterface;
use RuntimeException;

/** A reservation that would take a tenant, or the customer paying for it, past its monthly cap. */
final class MonthlyCapReached extends RuntimeException
{
    public function __construct(
        public readonly int $cap,
        public readonly int $spent,
        public readonly DateTimeInterface $resetsAt,
        public readonly string $whose,
    ) {
        parent::__construct("The {$this->whose} monthly cap of {$this->cap} credits is reached ({$this->spent} spent this month).");
    }
}
