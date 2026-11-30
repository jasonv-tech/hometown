<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContractorProfileChangeRequest;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the contractor when an admin approves or rejects a profile
 * change request they submitted. On rejection, includes the reason so
 * the contractor knows what to fix.
 */
class ContractorProfileChangeDecidedMail extends QueuedMail
{
    public function __construct(
        public ContractorProfileChangeRequest $request,
    ) {}

    public function envelope(): Envelope
    {
        $approved = $this->request->status === ContractorProfileChangeRequest::STATUS_APPROVED;
        $verb = $approved ? 'approved' : 'rejected';

        return new Envelope(
            subject: "Your profile change was {$verb}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contractor.profile-change-decided',
            with: [
                'request' => $this->request,
                'fieldDiffs' => (array) $this->request->field_diffs,
                'isApproved' => $this->request->status === ContractorProfileChangeRequest::STATUS_APPROVED,
                'rejectionReason' => $this->request->rejection_reason,
                'profileUrl' => url('/portal/account'),
            ],
        );
    }
}
