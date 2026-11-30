<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Store\PluginRequestBuilder;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** To the team: a developer said they will build a request. Replying reaches the developer. */
final class PluginRequestBuilderMail extends QueuedMail
{
    public function __construct(
        public readonly PluginRequestBuilder $builder,
        public readonly string $requestName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->builder->email, $this->builder->name)],
            subject: $this->builder->name.' wants to build '.$this->requestName,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin.plugin-request-builder', with: [
            'builder' => $this->builder,
            'requestName' => $this->requestName,
            'requestUrl' => url('/requests/'.$this->builder->slug),
        ]);
    }
}
