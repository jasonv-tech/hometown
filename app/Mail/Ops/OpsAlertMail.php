<?php

declare(strict_types=1);

namespace App\Mail\Ops;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A short alert for the team: what happened, and what to do about it. */
final class OpsAlertMail extends Mailable
{
    use Queueable;

    /** @param list<string> $lines */
    public function __construct(public readonly string $title, public readonly array $lines) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Hometown ops] '.$this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ops.alert', with: ['lines' => $this->lines]);
    }
}
