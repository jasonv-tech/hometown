<?php

declare(strict_types=1);

namespace App\Events\Appointments;

use App\Models\Appointment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class AppointmentStatusChanged
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Appointment $appointment,
        public string $previousStatus,
        public string $newStatus,
    ) {}
}
