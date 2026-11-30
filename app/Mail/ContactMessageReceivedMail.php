<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\TeamInbox;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** To someone signed in who wrote through the contact page: it arrived, here is what they sent, and a reply reaches the team. */
final class ContactMessageReceivedMail extends QueuedMail
{
    public function __construct(
        public readonly string $senderName,
        public readonly string $topic,
        public readonly string $body,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [TeamInbox::replyTo()],
            subject: 'We got your message',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-received');
    }
}
