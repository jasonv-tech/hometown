<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Actions\Appointments\CreateAppointmentAction;
use App\Events\Calls\CallBookedFromIntake;
use App\Models\Appointment;
use App\Models\CallDraft;
use App\Models\Company;
use App\Models\User;
use App\Services\SchedulingService;
use App\Support\Typed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class CommitCallBookingAction
{
    public function __construct(
        private RegisterGuestCallerAction $registerGuest,
        private SchedulingService $scheduling,
        private CreateAppointmentAction $createAppointment,
    ) {}

    /**
     * Books the job the team took on a call. Replaying the same draft returns the appointment it already made.
     *
     * @param  array<string, mixed>  $payload
     */
    public function execute(array $payload, User $rep): Appointment
    {
        $draftId = Typed::int($payload['draft_id'] ?? null);
        $existing = $draftId !== 0 ? Appointment::query()->where('created_from_draft_id', $draftId)->first() : null;
        if ($existing instanceof Appointment) {
            return $existing;
        }

        $slotStart = Date::parse(Typed::string(data_get($payload, 'slot.start')));
        $durationM = Typed::int(data_get($payload, 'slot.duration_minutes'), 60);

        return DB::transaction(function () use ($payload, $rep, $draftId, $slotStart, $durationM): Appointment {
            $customer = $this->resolveCustomer($payload);
            $companyId = Typed::int(data_get($payload, 'slot.company_id'));
            $company = $companyId !== 0 ? Company::query()->findOrFail($companyId) : Company::query()->where('is_admin', true)->firstOrFail();
            $listingId = Typed::int($payload['listing_id'] ?? null);
            $packageId = Typed::int($payload['package_id'] ?? null);
            if (! $this->scheduling->validateSlot(listingId: $listingId !== 0 ? $listingId : null, start: $slotStart, durationM: $durationM, packageId: $packageId !== 0 ? $packageId : null)) {
                throw new RuntimeException('Slot is no longer available. Please refresh the quote.');
            }

            $appointment = $this->createAppointment->execute($this->buildAppointmentData($payload, $slotStart, $durationM), $customer, $company);
            $draft = $draftId !== 0 ? CallDraft::query()->find($draftId) : null;
            $draft?->update(['status' => CallDraft::STATUS_CONVERTED, 'appointment_id' => $appointment->id, 'customer_user_id' => $customer->id]);
            $appointment->forceFill(['source' => 'call_intake', 'created_from_draft_id' => $draft?->id, 'created_by_rep_id' => $rep->id])->save();
            event(new CallBookedFromIntake($appointment->refresh(), $rep, $draft));

            return $appointment;
        });
    }

    /**
     * The caller's account, or a guest account for their number.
     *
     * @param  array<string, mixed>  $payload
     */
    private function resolveCustomer(array $payload): User
    {
        $userId = Typed::int(data_get($payload, 'customer.user_id'));
        if ($userId !== 0) {
            return User::query()->findOrFail($userId);
        }

        return $this->registerGuest->execute(
            Typed::string(data_get($payload, 'customer.phone_e164')),
            Typed::filled(data_get($payload, 'customer.name')),
            Typed::filled(data_get($payload, 'customer.email')),
        );
    }

    /**
     * The appointment row from what the call panel sent.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function buildAppointmentData(array $payload, Carbon $start, int $duration): array
    {
        return [
            'listing_id' => $payload['listing_id'] ?? null,
            'listing_package_id' => $payload['package_id'] ?? null,
            'scheduled_at' => $start,
            'details' => $payload['description'] ?? null,
            'contact_phone' => data_get($payload, 'customer.phone_e164'),
            'time_estimate_minutes' => $duration,
            'duration_minutes' => $duration,
        ];
    }
}
