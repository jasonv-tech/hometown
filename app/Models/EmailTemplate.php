<?php

declare(strict_types=1);

namespace App\Models;

use Override;

/** An email campaign template, written in Markdown. */
class EmailTemplate extends MessageTemplate
{
    #[Override]
    protected function bodyText(): string
    {
        return $this->body_markdown;
    }
}
