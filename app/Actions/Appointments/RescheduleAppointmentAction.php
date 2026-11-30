<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Exceptions\RescheduleRefusedException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\ProviderAvailability;
use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Moves a booking, the one door the web, the assistant and the app all go through: the calendar is
 * checked, the move is queued behind the company's lock, the old hour is handed back and the new one
 * taken. Customers stay within the pro's hours; only a move at short notice spends the allowance.
 */
final readonly class RescheduleAppointmentAction
{
    /** How much warning makes a move cost the other party nothing. */
    private const int NOTICE_HOURS = 24;

    private const int SHORT_NOTICE_MOVES = 2;

    public function __construct(private AvailabilityService $availability) {}

    /**
     * @throws RescheduleRefusedException a customer outside the pro's hours, a finished job, or a third short-notice move
     * @throws SlotUnavailableException somebody is already in that hour
     */
    public function execute(Appointment $appointment, Carbon $newDate, bool $asContractor): Appointment
    {
        if (! $asContractor && ! $this->availability->isWithinWorkingHours($appointment->company_id, $newDate)) {
            throw new RescheduleRefusedException('Outside working hours.');
        }

        $estimate = $appointment->time_estimate_minutes;
        $minutes = is_numeric($estimate) && (int) $estimate > 0 ? (int) $estimate : 60;
        // Google is asked here, before any lock: a slow call inside the transaction would stall the calendar.
        $this->refuseIfTaken($appointment, $newDate, $minutes, external: true);

        DB::transaction(function () use ($appointment, $newDate, $asContractor, $minutes): void {
            $this->lockCalendar($appointment);
            $avail = $this->availability->availabilityRowFor($appointment->company_id, $newDate, lock: true);
            $locked = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $shortNotice = $this->refuseOnTheLockedRow($locked, $asContractor);
            $this->refuseIfTaken($locked, $newDate, $minutes, external: false);
            $previousDate = $locked->scheduled_at?->copy();
            $this->moveRow($locked, $newDate, $asContractor, $shortNotice);
            $this->swapSlots($locked, $previousDate, $avail, $newDate, $minutes);
            $appointment->setRawAttributes($locked->getAttributes(), true);
        }, attempts: 3);

        return $appointment;
    }

    /** @throws SlotUnavailableException */
    private function refuseIfTaken(Appointment $appointment, Carbon $at, int $minutes, bool $external): void
    {
        $taken = $this->availability->hasConflict(
            $appointment->company_id,
            $at,
            $at->copy()->addMinutes($minutes),
            respectWorkingHours: false,
            excludeAppointmentId: $appointment->id,
            includeExternalCalendars: $external,
        );
        if ($taken) {
            throw new SlotUnavailableException;
        }
    }

    /** The company row queues every move on one calendar; it always exists, unlike the availability row. */
    private function lockCalendar(Appointment $appointment): void
    {
        if ($appointment->company_id !== null) {
            DB::table('companies')->where('id', $appointment->company_id)->lockForUpdate()->first();
        }
    }

    /**
     * The stage and the allowance, read on the locked row; true when this move comes at short notice.
     *
     * @throws RescheduleRefusedException
     */
    private function refuseOnTheLockedRow(Appointment $locked, bool $asContractor): bool
    {
        if (! in_array($locked->status, Appointment::BOOKED, true)) {
            throw new RescheduleRefusedException('Cannot reschedule at this stage.');
        }

        $shortNotice = $locked->scheduled_at !== null && $locked->scheduled_at->lessThan(now()->addHours(self::NOTICE_HOURS));
        $used = $asContractor ? $locked->reschedules_contractor : $locked->reschedules_customer;
        if ($shortNotice && $used >= self::SHORT_NOTICE_MOVES) {
            throw new RescheduleRefusedException($asContractor
                ? 'This has already been moved twice at short notice. Call your customer to agree on a time.'
                : 'This has already been moved twice at short notice. Call your pro to agree on a time.');
        }

        return $shortNotice;
    }

    /** A request the pro gives a time to is confirmed; the reminders go out again for the new time. */
    private function moveRow(Appointment $locked, Carbon $newDate, bool $asContractor, bool $shortNotice): void
    {
        $waiting = $locked->status === 'pending';
        $locked->forceFill([
            'scheduled_at' => $newDate,
            'status' => $waiting && ! $asContractor ? 'pending' : 'scheduled',
            'accepted_at' => $waiting && $asContractor ? now() : $locked->accepted_at,
            'reminder_day_sent_at' => null,
            'reminder_hour_sent_at' => null,
        ]);
        if ($shortNotice && $asContractor) {
            $locked->reschedules_contractor++;
        } elseif ($shortNotice) {
            $locked->reschedules_customer++;
        }

        $locked->save();
    }

    /** The hour it left, handed back on the row of its own date, and the new one held after a re-read. */
    private function swapSlots(Appointment $locked, ?Carbon $previousDate, ?ProviderAvailability $avail, Carbon $newDate, int $minutes): void
    {
        if ($previousDate instanceof Carbon) {
            $this->availability->availabilityRowFor($locked->company_id, $previousDate, lock: true)
                ?->releaseBusySlot($previousDate->toIso8601String(), $locked->id);
        }

        $avail?->refresh();
        $avail?->markAsBusy($newDate->toIso8601String(), $minutes, $locked->id);
    }
}
