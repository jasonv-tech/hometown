<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use App\Models\Platform\ApiWebhookEndpoint;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To the account owner when an endpoint failed every retry of a delivery and stopped receiving events. */
final class WebhookDisabledMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly ApiWebhookEndpoint $endpoint) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your webhook endpoint was disabled');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.platform.webhook-disabled', with: [
            'endpoint' => $this->endpoint->url,
            'environment' => $this->endpoint->environment,
            'url' => route('portal.developer.webhooks'),
        ]);
    }
}
