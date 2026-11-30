<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\Company;
use App\Notifications\AppointmentNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * A text to a customer who booked by text, written at night and sent when the
 * morning comes. The job is read again then: a text about a job cancelled in
 * the meantime is not sent.
 */
final class SendQuietedCustomerText implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $appointmentId,
        public readonly string $type,
    ) {
        $this->onQueue('notifications');
    }

    public function handle(AppointmentNotifier $service): void
    {
        $appointment = Appointment::query()->find($this->appointmentId);
        if ($appointment === null) {
            return;
        }

        // With its business even if it closed its account overnight: that is what the text is about.
        $appointment->setRelation('company', Company::withTrashed()->find($appointment->company_id));

        $service->textTheCustomerNow($appointment, $this->type);
    }
}
