<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A message from the contact page by someone not signed in, to the team; a reply goes to the address they typed. */
final class ContactMessageMail extends QueuedMail
{
    public function __construct(
        public readonly string $senderName,
        public readonly string $senderEmail,
        public readonly string $topic,
        public readonly string $body,
        /** An account uses the address typed, though nobody signed in to send it. */
        public readonly bool $accountUsesIt = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: "Website message: {$this->topic}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin.contact-message');
    }
}
