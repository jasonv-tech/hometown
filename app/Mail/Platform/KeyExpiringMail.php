<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use Illuminate\Mail\Mailables\Content;
use Override;

/** To the account owner two weeks before a key with an expiry date stops working. */
final class KeyExpiringMail extends ApiKeyMail
{
    public function content(): Content
    {
        return new Content(view: 'emails.platform.key-expiring', with: [
            ...$this->shared(),
            'environment' => $this->key->environment->value,
            'date' => $this->key->expires_at?->utc()->format('F j, Y \a\t H:i \U\T\C') ?? '',
        ]);
    }

    #[Override]
    protected function headline(): string
    {
        return "Your API key {$this->key->name} stops working soon";
    }
}
