<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Models\Appointment;
use App\Models\AppointmentHistory;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The team moves a job to another company the way a pass moves it: the calendar hour, the conversation and, for a job
 * booked by text, the account it is filed under. The customer hears who is coming, the new pro gets the booking and
 * the previous pro hears it moved.
 */
final readonly class ReassignAppointmentAction
{
    public function __construct(private HandOverAppointmentAction $handOver, private AppointmentNotifier $notifier) {}

    /** The company the job left, or null when the new one already had it. */
    public function execute(Appointment $appointment, Company $to, ?User $actor, ?string $note): ?Company
    {
        $from = DB::transaction(function () use ($appointment, $to, $actor, $note): ?Company {
            $from = $this->handOver->execute($appointment, $to);
            if ($from instanceof Company) {
                $why = $note !== null && trim($note) !== '' ? " ({$note})" : '';
                AppointmentHistory::query()->create([
                    'appointment_id' => $appointment->id,
                    'status' => $appointment->fresh()->status ?? $appointment->status,
                    'note' => 'Contractor reassigned: '.(Typed::filled($from->name) ?? '—').' → '.$to->name.$why,
                    'actor_id' => $actor?->id,
                ]);
            }

            return $from;
        });
        if (! $from instanceof Company) {
            return null;
        }

        $moved = $appointment->fresh(['user', 'company.owner', 'listing', 'customer']);
        try {
            if ($moved instanceof Appointment) {
                $this->notifier->notifyReassigned($moved, $from->loadMissing('owner'));
            }
        } catch (Throwable $throwable) {
            Log::warning('[assignContractor] notify failed', ['appointment_id' => $appointment->id, 'error' => $throwable->getMessage()]);
        }

        return $from;
    }
}
