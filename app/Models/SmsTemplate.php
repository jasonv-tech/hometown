<?php

declare(strict_types=1);

namespace App\Models;

use Override;

/** A text message campaign template. */
class SmsTemplate extends MessageTemplate
{
    #[Override]
    protected function bodyText(): string
    {
        return $this->body;
    }
}
