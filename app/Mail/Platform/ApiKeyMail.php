<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use App\Models\Platform\ApiKey;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** An email to an account owner about one of their keys: its name, its prefix and a link to the dashboard. */
abstract class ApiKeyMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly ApiKey $key) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline());
    }

    /** @return array{name: string, prefix: string, url: string} what every key email shows */
    protected function shared(): array
    {
        return ['name' => (string) $this->key->name, 'prefix' => (string) $this->key->prefix, 'url' => route('portal.developer')];
    }

    abstract protected function headline(): string;
}
