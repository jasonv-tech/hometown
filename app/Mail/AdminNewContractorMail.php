<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminNewContractorMail extends QueuedMail
{
    public function __construct(public User $contractor) {}

    public function envelope(): Envelope
    {
        $name = $this->contractor->nameOrEmail();

        return new Envelope(
            subject: "New contractor pending review: {$name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin.new-contractor',
            with: [
                'contractor' => $this->contractor,
                'reviewUrl' => url('/dashboard/v2/verifications'),
            ],
        );
    }
}
