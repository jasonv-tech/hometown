<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use App\Models\Platform\ApiKey;
use Illuminate\Mail\Mailables\Content;
use Override;

/** To the account owner when Hometown pauses one of their keys. */
final class KeyPausedMail extends ApiKeyMail
{
    public function __construct(ApiKey $key, public readonly string $reason)
    {
        parent::__construct($key);
    }

    public static function why(string $reason): string
    {
        return match ($reason) {
            'spend_velocity' => 'it spent credits much faster than it usually does',
            'new_country' => 'it was used from a country it had never been used from',
            'night_burst' => 'it made far more calls overnight than it usually does',
            'error_ratio' => 'most of its recent calls were refused',
            default => 'its activity looked unusual',
        };
    }

    public function content(): Content
    {
        return new Content(view: 'emails.platform.key-paused', with: [...$this->shared(), 'environment' => $this->key->environment->value, 'why' => self::why($this->reason)]);
    }

    #[Override]
    protected function headline(): string
    {
        return "We paused your API key {$this->key->name}";
    }
}
