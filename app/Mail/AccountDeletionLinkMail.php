<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The link that confirms deleting an account from the web. Queued, so the page
 * answers as fast when the address has an account as when it has none.
 */
final class AccountDeletionLinkMail extends QueuedMail
{
    public function __construct(public readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your account deletion');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.account-deletion-link');
    }
}
