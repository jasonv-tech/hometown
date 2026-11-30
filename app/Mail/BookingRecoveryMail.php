<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use App\Support\TeamInbox;
use App\Support\Typed;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to customers whose AI booking confirmation never persisted because of
 *the guest→user migration auto-confirm bug (fixed ). Human-toned,
 * personally signed, no "AI" anywhere.
 */
class BookingRecoveryMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public string $firstName;

    public function __construct(
        public User $user,
        public ?string $attemptedTime = null,
        public ?string $serviceLabel = null,
    ) {
        $this->firstName = (Typed::filled($user->first_name) ?? 'there');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [TeamInbox::replyTo()],
            subject: "Your booking didn't go through, and that's on us",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.appointments.booking-recovery',
            with: [
                'firstName' => $this->firstName,
                'attemptedTime' => $this->attemptedTime,
                'serviceLabel' => $this->serviceLabel,
            ],
        );
    }
}
