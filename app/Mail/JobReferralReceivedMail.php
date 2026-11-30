<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\JobReferral;
use App\Support\EmailDate;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class JobReferralReceivedMail extends QueuedMail
{
    public JobReferral $referral;

    public function __construct(JobReferral $referral)
    {
        $this->referral = $referral->loadMissing(['from', 'appointment.listing']);
    }

    public function envelope(): Envelope
    {
        $fromName = trim(($this->referral->from->first_name ?? '').' '.($this->referral->from->last_name ?? ''));
        $fromName = $fromName !== '' ? $fromName : 'A pro';

        $service = Typed::filled($this->referral->appointment?->display_service_title) ?? 'a job';

        return new Envelope(
            subject: "{$fromName} sent you a job: {$service}",
        );
    }

    public function content(): Content
    {
        $appt = $this->referral->appointment;

        return new Content(
            markdown: 'emails.referrals.received',
            with: [
                'referral' => $this->referral,
                'fromName' => (Typed::filled(trim(($this->referral->from->first_name ?? '').' '.($this->referral->from->last_name ?? ''))) ?? 'A pro'),
                'serviceTitle' => Typed::filled($appt?->display_service_title) ?? 'A job',
                'scheduledAt' => EmailDate::at($appt?->scheduled_at),
                'reason' => $this->referral->reason,
                'commissionPct' => round(($this->referral->commission_bps ?? 0) / 100, 2),
                'expiresAt' => $this->referral->expires_at !== null ? EmailDate::at($this->referral->expires_at) : null,
                'reviewUrl' => url('/portal/contractor/referrals'),
            ],
        );
    }
}
