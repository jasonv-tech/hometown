<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use App\Models\Platform\ApiKey;
use Illuminate\Mail\Mailables\Content;
use Override;

/** To the account owner when a key looked unusual but keeps working (live keys by default). */
final class KeyFlaggedMail extends ApiKeyMail
{
    public function __construct(ApiKey $key, public readonly string $reason)
    {
        parent::__construct($key);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.platform.key-flagged', with: [...$this->shared(), 'why' => KeyPausedMail::why($this->reason)]);
    }

    #[Override]
    protected function headline(): string
    {
        return "Unusual activity on your API key {$this->key->name}";
    }
}
