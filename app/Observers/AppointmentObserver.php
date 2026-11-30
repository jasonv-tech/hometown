<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\CustomerLifecycleStage;
use App\Events\Appointments\AppointmentStatusChanged;
use App\Models\Appointment;
use App\Models\Customer;
use App\Services\ContractorJobLinker;
use App\Support\Typed;

final class AppointmentObserver
{
    /**
     * Every appointment gets the contractor's job row here rather than at each call site: the assistant books straight
     * through the model, and a booking made by text has to arrive on the phone with something to edit.
     */
    public function created(Appointment $appointment): void
    {
        resolve(ContractorJobLinker::class)->link($appointment);
        $this->moveTheCustomerAlong($appointment);
    }

    public function updated(Appointment $appointment): void
    {
        // Track status changes and dispatch event. Some legacy rows store
        // numeric statuses (1..7); cast everything to string so the event
        // signature is satisfied.
        if ($appointment->wasChanged(['status', 'customer_id'])) {
            $this->moveTheCustomerAlong($appointment);
        }

        // A job passed to another business leaves this book's record with one job fewer.
        if ($appointment->wasChanged('customer_id') && Typed::given($appointment->getOriginal('customer_id'))) {
            $this->settle(Typed::int($appointment->getOriginal('customer_id')));
        }

        if ($appointment->wasChanged('status')) {
            event(new AppointmentStatusChanged(
                $appointment,
                Typed::string($appointment->getOriginal('status')),
                (string) $appointment->status,
            ));
        }

        // Keep the phone's copy in step with a reschedule or a price change.
        if ($appointment->wasChanged([
            'scheduled_at', 'status', 'service_title', 'service_address',
            'price_min', 'price_max', 'time_estimate_minutes',
        ])) {
            resolve(ContractorJobLinker::class)->link($appointment);
        }
    }

    /**
     * "Job booked" lasts while a job is ahead: once the last one is called off, declined or passed on, the record goes
     * back to "Past customer", or to "Lead" if nothing was ever finished. A stage the pro set stays. Public for a write
     * that skips the model, as the automatic cancellation's.
     */
    public function settle(int $customerId): void
    {
        if ($this->hasAJobAhead($customerId)) {
            return;
        }

        $finished = Appointment::where('customer_id', $customerId)->where('status', 'completed')->exists();
        $this->move($customerId, $finished ? CustomerLifecycleStage::Customer : CustomerLifecycleStage::Lead, ['active']);
    }

    /**
     * A customer's stage follows their jobs: booked makes them "Job booked", a finished job "Past customer", and a past
     * customer who books again is "Job booked" while a job is ahead. A lead the pro marked "Gone quiet" or "Lost" who
     * books is back too; nothing else a pro set moves.
     */
    private function moveTheCustomerAlong(Appointment $appointment): void
    {
        if ((($appointment->customer_id ?? 0) === 0)) {
            return;
        }

        $id = (int) $appointment->customer_id;
        match (true) {
            in_array($appointment->status, [...Appointment::BOOKED, ...Appointment::UNDER_WAY], true) => $this->move($id, CustomerLifecycleStage::Active, ['lead', 'customer', 'dormant', 'churned']),
            $appointment->status === 'completed' && ! $this->hasAJobAhead($id) => $this->move($id, CustomerLifecycleStage::Customer, ['lead', 'active', 'dormant', 'churned']),
            default => $this->settle($id),
        };
    }

    private function hasAJobAhead(int $customerId): bool
    {
        return Appointment::where('customer_id', $customerId)->ahead()->exists();
    }

    /** @param  list<string>  $from */
    private function move(int $customerId, CustomerLifecycleStage $stage, array $from): void
    {
        Customer::whereKey($customerId)->whereIn('lifecycle_stage', $from)->update(['lifecycle_stage' => $stage->value]);
    }
}
