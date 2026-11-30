<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

final class AppointmentStaleWarningMail extends QueuedMail
{
    public function __construct(
        public readonly Appointment $appointment,
        public readonly User $contractor,
        public readonly int $warningNumber,
        public readonly int $hoursOverdue,
        public readonly int $daysUntilCancel,
    ) {}

    public function envelope(): Envelope
    {
        $job = $this->job();
        $subject = match ($this->warningNumber) {
            1 => "Reminder: {$job} needs an update",
            2 => "Reminder: {$job} still needs an update",
            default => "Last reminder: we'll cancel {$job} in {$this->daysUntilCancel} ".Str::plural('day', $this->daysUntilCancel).' unless you update it',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.appointments.stale-warning',
            with: [
                'appointment' => $this->appointment,
                'contractorName' => $this->contractor->first_name ?? 'there',
                'serviceTitle' => $this->appointment->display_service_title ?? 'service',
                'customerName' => $this->appointment->customerLabel(),
                'scheduledAt' => $this->appointment->scheduled_at,
                'warningNumber' => $this->warningNumber,
                'hoursOverdue' => $this->hoursOverdue,
                'daysUntilCancel' => $this->daysUntilCancel,
                'detailUrl' => url('/portal/contractor/projects/'.$this->appointment->id),
            ],
        );
    }

    /** "Gate repair for Maria Lopez": a pro with two fence jobs knows which one without opening it. */
    private function job(): string
    {
        $service = $this->appointment->display_service_title !== null && $this->appointment->display_service_title !== '' ? $this->appointment->display_service_title : 'service';
        $customer = $this->appointment->customerLabel();

        return ($customer ?? '') !== '' ? "{$service} for {$customer}" : $service;
    }
}
