<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContractorPendingReviewMail extends QueuedMail
{
    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: self::title($this->user),
        );
    }

    /** Until their ID is in there is nothing to review yet: the email asks for it. */
    public static function title(User $user): string
    {
        return ContractorCompleteProfileMail::needsId($user) ? 'Send your ID so we can verify your business' : 'We’re reviewing your business';
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contractor.pending-review',
            with: [
                'user' => $this->user,
                'userName' => $this->user->first_name,
                'title' => self::title($this->user),
                // Verifying starts with their ID: say so while it is not in.
                'needsId' => ContractorCompleteProfileMail::needsId($this->user),
            ],
        );
    }
}
