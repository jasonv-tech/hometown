<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Actions\Chat\OpenAppointmentThreadAction;
use App\Actions\Crm\CreateCustomerAction;
use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Services\AvailabilityService;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * A job moves to another business with everything that belongs to it: the hour on the calendar, the conversation with
 * the customer on the site and in the app, and, for a job booked by text, the account it is filed under. More in
 * docs/internal/audit/HandOverAppointmentAction.md.
 */
final readonly class HandOverAppointmentAction
{
    public function __construct(
        private AvailabilityService $availability,
    ) {}

    public function execute(Appointment $appointment, Company $to, bool $accepted = false): ?Company
    {

        return DB::transaction(function () use ($appointment, $to, $accepted): ?Company {
            $fromId = Typed::int(Appointment::whereKey($appointment->id)->value('company_id'));
            DB::table('companies')->whereIn('id', [$fromId, $to->id])->orderBy('id')->lockForUpdate()->get();
            $job = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($job->company_id === $to->id) {
                return null;
            }

            $from = $job->company;
            $this->moveTheJob($job, $from, $to, $accepted);
            $this->conversationsGoWithIt($job);

            return $from;
        });
    }

    /**
     * The job off the old calendar and onto the new one, with its customer there. A job booked by text is filed
     * under the pro who owns it, and follows them.
     */
    private function moveTheJob(Appointment $job, ?Company $from, Company $to, bool $accepted): void
    {
        $at = $job->scheduled_at;
        if ($at !== null && $from instanceof Company) {
            $this->availability->availabilityRowFor($from->id, $at, lock: true)?->releaseBusySlot($at->toIso8601String(), $job->id);
        }

        $job->forceFill([
            'company_id' => $to->id,
            'user_id' => $job->isFiledUnderThePro() ? $to->owner_id : $job->user_id,
            'customer_id' => $this->customerIn($to, $job->customer_id),
            ...($accepted ? ['accepted_at' => now()] : []),
        ])->save();

        if ($at !== null) {
            $minutes = ($job->time_estimate_minutes ?? 0) > 0 ? (int) $job->time_estimate_minutes : 60;
            $this->availability->availabilityRowFor($to->id, $at, lock: true)?->markAsBusy($at->toIso8601String(), $minutes, $job->id);
        }
    }

    /**
     * The texts that booked the job leave it, the panel still showing the conversation that booked it, and the
     * customer's conversation about the job goes to the pro doing the work, by the same rule that opens it.
     */
    private function conversationsGoWithIt(Appointment $job): void
    {
        $texts = ChatThread::where('origin_type', 'sms')->where('appointment_id', $job->id)->orderByDesc('id')->pluck('id');
        if ($texts->isNotEmpty()) {
            $booking = $job->bookingThread();
            if ($booking instanceof ChatThread && $job->getMeta(Appointment::META_BOOKED_IN) === null) {
                $job->setMeta(Appointment::META_BOOKED_IN, (string) $booking->id);
            }

            ChatThread::whereKey($texts)->update(['appointment_id' => null]);
            $job->setMeta(Appointment::META_HANDED_OVER_TEXTS, Typed::string($texts->first()));
        }

        // A job with no conversation does not get one here.
        if ($job->thread()->exists()) {
            resolve(OpenAppointmentThreadAction::class)->execute($job);
        }
    }

    /**
     * The job's customer in the book of the business taking it: the same person
     * found there by account, email or phone, or added to it. Left with the old business's
     * record, the job's work counted for no customer on the new pro's page.
     */
    private function customerIn(Company $to, ?int $customerId): ?int
    {
        $record = $customerId !== null ? Customer::withTrashed()->find($customerId) : null;
        if ($record === null || $record->company_id === $to->id) {
            return $customerId;
        }

        return resolve(CreateCustomerAction::class)->execute($to->id, [
            'user_id' => $record->user_id,
            'first_name' => (string) $record->first_name,
            'last_name' => (string) $record->last_name,
            'email' => $record->email,
            'phone_e164' => $record->phone_e164,
            'source' => 'handover',
            'source_ref' => (string) $record->id,
        ])->id;
    }
}
