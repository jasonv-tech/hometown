<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use App\Models\Platform\ApiTenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** An email to an account's billing contact about its live credits: the account and what is left of them. */
abstract class CreditsMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly ApiTenant $tenant, public readonly int $remaining) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline());
    }

    /** @return array{account: string, remaining: string} what every credits email shows */
    protected function shared(): array
    {
        return ['account' => (string) $this->tenant->name, 'remaining' => number_format($this->remaining)];
    }

    abstract protected function headline(): string;
}
