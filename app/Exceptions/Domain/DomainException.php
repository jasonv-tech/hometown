<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use App\Exceptions\ApplicationException;

/**
 * Generic domain-level failure: invariant violation, forbidden transition,
 * stale state. Use a more specific subclass when available.
 */
class DomainException extends ApplicationException
{
    public function __construct(string $message = 'Domain rule violated', string $errorCode = 'DOMAIN_ERROR', int $code = 422)
    {
        parent::__construct($message, $errorCode, $code);
    }
}
