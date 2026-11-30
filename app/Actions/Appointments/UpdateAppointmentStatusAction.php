<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Enums\AppointmentStatus;
use App\Exceptions\Domain\DomainException;
use App\Models\Appointment;
use App\Notifications\AppointmentNotifier;

final readonly class UpdateAppointmentStatusAction
{
    public function __construct(
        private AppointmentNotifier $notifications,
    ) {}

    public function execute(int $appointmentId, AppointmentStatus $status): Appointment
    {
        $appointment = Appointment::query()->with(['listing', 'user', 'company', 'package'])->findOrFail($appointmentId);
        // On the way, arrived and started belong to the job's day; on the way and started tell the customer at once.
        $underWay = [AppointmentStatus::OnRoute, AppointmentStatus::Arrived, AppointmentStatus::InProgress];
        if (in_array($status, $underWay, true) && $appointment->isOffItsDay()) {
            throw new DomainException($appointment->offItsDayNote());
        }

        $appointment->update(['status' => $status->value]);

        $takenOn = [AppointmentStatus::Scheduled, AppointmentStatus::OnRoute, AppointmentStatus::Arrived, AppointmentStatus::InProgress];
        if (in_array($status, $takenOn, true) && $appointment->accepted_at === null) {
            // A confirmed booking is an accepted one, and so is a job the pro is on the way to:
            // the stale checks and the lists read accepted_at.
            $appointment->forceFill(['accepted_at' => now()])->save();
        }

        match ($status) {
            AppointmentStatus::Scheduled => $this->notifications->notifyAccepted($appointment),
            AppointmentStatus::Declined => $this->notifications->notifyDeclined($appointment),
            AppointmentStatus::OnRoute => $this->notifications->notifyEnRoute($appointment),
            AppointmentStatus::InProgress => $this->notifications->notifyStarted($appointment),
            default => null,
        };

        return $appointment;
    }
}
