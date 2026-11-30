<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContractorProfileChangeRequest;
use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to platform admins when a verified contractor submits a change to a critical profile field (business name,
 * hourly rate, primary specialty, etc.). The email surfaces the diff so admins can decide without leaving their inbox
 * if the change is trivial enough.
 */
class ContractorProfileChangeRequestedMail extends QueuedMail
{
    public function __construct(
        public User $contractor,
        public ContractorProfileChangeRequest $request,
    ) {}

    public function envelope(): Envelope
    {
        $name = $this->contractor->nameOrEmail();

        return new Envelope(
            subject: "Profile change pending review: {$name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contractor.profile-change-requested',
            with: [
                'contractor' => $this->contractor,
                'request' => $this->request,
                'fieldDiffs' => (array) $this->request->field_diffs,
                'reviewUrl' => url('/dashboard/v2/verifications#profile-changes'),
            ],
        );
    }
}
