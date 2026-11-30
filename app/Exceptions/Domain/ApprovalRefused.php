<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

/**
 * A pro who is not ready to approve: their profile is missing what customer
 * search needs, or they have not sent an acceptable ID. The team can still
 * go ahead, by saying so.
 */
final class ApprovalRefused extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 'APPROVAL_REFUSED');
    }
}
