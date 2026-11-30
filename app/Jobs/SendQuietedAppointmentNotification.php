<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * An appointment push/SMS that landed inside the receiver's quiet hours,
 * re-dispatched to fire the moment the window opens. Quiet hours delay a
 * notification, they never delete it.
 */
final class SendQuietedAppointmentNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $userId,
        public readonly int $appointmentId,
        public readonly string $type,
    ) {
        $this->onQueue('notifications');
    }

    public function handle(AppointmentNotifier $service): void
    {
        $user = User::find($this->userId);
        $appointment = Appointment::find($this->appointmentId);
        if ($user === null || $appointment === null) {
            return;
        }

        // Deliver straight away: the hold has already been served, so going
        // back through the quiet-hours check would only defer it again.
        $service->deliverNow($user, $this->type, $appointment);
    }
}
