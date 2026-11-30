<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Appointment;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class AppointmentAutoCancelledMail extends QueuedMail
{
    public function __construct(
        public readonly Appointment $appointment,
        public readonly User $recipient,
        /** 'client' | 'contractor' */
        public readonly string $audience,
    ) {}

    public function envelope(): Envelope
    {
        $serviceTitle = $this->appointment->display_service_title ?? 'service';

        return new Envelope(subject: "Cancelled: {$serviceTitle}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.appointments.auto-cancelled',
            with: [
                'appointment' => $this->appointment,
                'recipientName' => $this->recipient->first_name ?? 'there',
                'audience' => $this->audience,
                'serviceTitle' => $this->appointment->display_service_title ?? 'service',
                // The customer reads the business they booked; the pro reads whose job it was.
                'companyName' => Typed::filled($this->appointment->company?->name) ?? 'your pro',
                'customerName' => $this->appointment->customerLabel(),
                'scheduledAt' => $this->appointment->scheduled_at,
                'rateUrl' => $this->audience === 'client'
                    ? config('app.url').'/portal/client/appointments/'.$this->appointment->id.'?rate=1'
                    : null,
            ],
        );
    }
}
