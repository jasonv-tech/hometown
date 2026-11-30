<?php

declare(strict_types=1);

namespace App\Listeners\Appointments;

use App\Events\Appointments\AppointmentStatusChanged;
use App\Models\AppointmentHistory;

final class RecordAppointmentHistory
{
    public function handle(AppointmentStatusChanged $event): void
    {
        AppointmentHistory::create([
            'appointment_id' => $event->appointment->id,
            'status' => $event->newStatus,
            'note' => AppointmentHistory::change($event->previousStatus, $event->newStatus),
            'actor_id' => auth()->id(),
        ]);
    }
}
