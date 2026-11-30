<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use App\Support\TeamInbox;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContractorRejectedMail extends QueuedMail
{
    public function __construct(public User $user, public string $reason) {}

    /** A reply reaches the team, as the email says it will. */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [TeamInbox::replyTo()],
            subject: 'We couldn’t verify your business yet',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contractor.rejected',
            with: [
                'user' => $this->user,
                'userName' => $this->user->first_name,
                'reason' => $this->reason,
            ],
        );
    }
}
