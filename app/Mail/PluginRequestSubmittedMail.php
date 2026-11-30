<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Store\PluginRequest;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** To the team: someone asked for an app or plugin from /requests. Approve puts it on the page; reject keeps it off. */
final class PluginRequestSubmittedMail extends QueuedMail
{
    public function __construct(public readonly PluginRequest $pluginRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->pluginRequest->requester_email, $this->pluginRequest->requester_name)],
            subject: 'New request: '.$this->pluginRequest->name,
        );
    }

    public function content(): Content
    {
        $link = fn (string $decision): string => URL::temporarySignedRoute('public-requests.moderate', now()->addDays(30), ['pluginRequest' => $this->pluginRequest->id, 'decision' => $decision]);

        return new Content(view: 'emails.admin.plugin-request', with: [
            'row' => $this->pluginRequest,
            'approveUrl' => $link('approve'),
            'rejectUrl' => $link('reject'),
        ]);
    }
}
