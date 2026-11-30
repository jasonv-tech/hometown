<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use RuntimeException;

/** The pro has no business number yet, so there is no line to text from; the app sends them to set one up. */
final class NoBusinessLine extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('no_business_line');
    }
}
