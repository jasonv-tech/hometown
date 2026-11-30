<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class ContractorInviteMail extends QueuedMail
{
    public function __construct(
        public readonly User $inviter,
        public readonly string $inviteUrl,
        public readonly ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        $name = trim(($this->inviter->first_name ?? '').' '.($this->inviter->last_name ?? ''));
        $from = $name !== '' ? $name : 'Hometown Workforce';

        return new Envelope(
            subject: $from.' invited you to Hometown Workforce',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contractor-invite',
            with: [
                'inviter' => $this->inviter,
                'inviteUrl' => $this->inviteUrl,
                'note' => $this->note,
            ],
        );
    }
}
