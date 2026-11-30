<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Enums\AppointmentStatus;
use App\Enums\CancellationReason;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Services\AvailabilityService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final readonly class CancelAppointmentAction
{
    public function __construct(
        private AppointmentNotifier $notifications,
        private AvailabilityService $availability,
    ) {}

    /**
     * Cancel an appointment owned by or involving the given user, with the reason when the caller knows it.
     *
     * @throws ModelNotFoundException when there is no such appointment
     * @throws AuthorizationException when the user is neither its customer, its pro nor an admin
     */
    public function execute(int $appointmentId, User $actingUser, ?CancellationReason $reason = null): Appointment
    {
        $appointment = Appointment::query()->with(['listing', 'company.owner', 'user', 'package'])->findOrFail($appointmentId);

        // A refusal the caller can show as an answer, not a server error.
        if (! $this->userCanCancel($appointment, $actingUser)) {
            throw new AuthorizationException('You can’t cancel this appointment.');
        }

        // One at a time: a second click, or a "done" at the same moment, waits here and then finds
        // what the first left. A job that is done, declined or already cancelled stays what it is.
        DB::transaction(function () use ($appointment, $appointmentId, $reason): void {
            $locked = Appointment::query()->whereKey($appointmentId)->lockForUpdate()->firstOrFail();
            $current = AppointmentStatus::fromStored($locked->status);
            if ($current instanceof AppointmentStatus && ! $current->canTransitionTo(AppointmentStatus::Cancelled)) {
                throw new AuthorizationException('This appointment is already '.strtolower($current->label()).'.');
            }

            if ($reason !== null) {
                $locked->forceFill(['cancellation_reason' => $reason])->save();
            }

            $locked->update(['status' => AppointmentStatus::Cancelled->value]);
            // The pro is told the time is open again: it is, on the calendar Homie books from.
            if ($appointment->scheduled_at !== null && $appointment->company_id !== null) {
                $this->availability->availabilityRowFor($appointment->company_id, $appointment->scheduled_at, lock: true)
                    ?->releaseBusySlot($appointment->scheduled_at->toIso8601String(), $appointment->id);
            }
        });
        // A pro who cancels their own job does not need an email about it; the customer does.
        // Homie on the pro's text line acts as the pro's account, but a cancellation the
        // customer asked for is theirs, and the pro hears about it.
        $byThePro = $appointment->company?->owner_id === $actingUser->id
            && $reason?->saidByTheCustomer() !== true;
        $this->notifications->notifyCancelled($appointment->refresh(), $byThePro ? $actingUser : null);

        return $appointment->refresh();
    }

    private function userCanCancel(Appointment $appointment, User $user): bool
    {
        return $appointment->user_id === $user->id
            || $appointment->company?->owner_id === $user->id
            || $user->isAdmin();
    }
}
