<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Address;
use App\Models\Appointment;
use App\Support\EmailDate;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminAppointmentScheduledMail extends QueuedMail
{
    public string $clientAddress;

    public string $companyAddress;

    public function __construct(public Appointment $appointment)
    {
        $this->clientAddress = $this->formatAddress($this->appointment->user?->defaultAddress);
        $this->companyAddress = $this->formatAddress($this->appointment->company?->address);
    }

    public function envelope(): Envelope
    {
        $scheduledAt = EmailDate::at($this->appointment->scheduled_at);
        $tag = $this->appointment->isQaTest() ? '[TEST] ' : '';

        return new Envelope(
            subject: "{$tag}Admin Booking: {$this->serviceName()} scheduled for {$scheduledAt}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.appointments.admin-new-service',
            with: [
                'appointment' => $this->appointment,
                'client' => $this->appointment->user,
                'company' => $this->appointment->company,
                'contractor' => $this->appointment->company?->owner,
                'serviceName' => $this->serviceName(),
                'packageName' => $this->appointment->package->title ?? null,
                'clientAddress' => $this->clientAddress,
                'companyAddress' => $this->companyAddress,
            ]
        );
    }

    protected function serviceName(): string
    {
        return Typed::filled($this->appointment->display_service_title)
            ?? Typed::filled($this->appointment->service_title)
            ?? $this->appointment->package->title
            ?? $this->appointment->listing->title
            ?? 'Service';
    }

    protected function formatAddress(?Address $address): string
    {
        $parts = array_filter(
            [$address?->line1, $address?->line2, $address?->city, $address?->state, $address?->zipcode, $address?->country],
            static fn (?string $part): bool => ($part ?? '') !== '',
        );

        return $parts !== [] ? implode(', ', $parts) : 'Not provided';
    }
}
