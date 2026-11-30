<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use App\Models\Platform\ApiKey;
use Illuminate\Mail\Mailables\Content;
use Override;

/** To the account owner the first time a key is used from a new country, paused or not. */
final class KeyNewCountryMail extends ApiKeyMail
{
    public function __construct(ApiKey $key, public readonly string $country, public readonly bool $paused)
    {
        parent::__construct($key);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.platform.key-new-country', with: [...$this->shared(), 'country' => $this->country, 'paused' => $this->paused]);
    }

    #[Override]
    protected function headline(): string
    {
        return "Your API key {$this->key->name} was used from a new country";
    }
}
