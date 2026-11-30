<?php

declare(strict_types=1);

namespace App\Mail\Ops;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Stripe said it could not count usage on a meter: credits sold through it may be off. */
final class StripeMeterAlertMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly string $eventId,
        public readonly string $eventType,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Hometown ops] Stripe could not count a meter event');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ops.stripe-meter-alert', with: ['eventId' => $this->eventId, 'eventType' => $this->eventType]);
    }
}
