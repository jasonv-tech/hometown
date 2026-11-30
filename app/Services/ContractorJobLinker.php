<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Models\Appointment;
use App\Support\Typed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Gives every appointment a job row the contractor's phone can hold. The app edits jobs, not appointments: price, time,
 * notes and photos all belong to an AppJob that syncs to the device. More in
 * docs/internal/audit/ContractorJobLinker.md.
 */
class ContractorJobLinker
{
    /** Idempotent: keyed on (contractor, appointment). */
    public function link(Appointment $appointment): ?AppJob
    {
        $contractor = $appointment->company?->owner;
        if (($contractor === null) || ($appointment->company_id === 0)) {
            return null;
        }

        try {
            $job = AppJob::withTrashed()->firstOrNew([
                'user_id' => $contractor->id,
                'appointment_id' => $appointment->id,
            ]);

            // The device addresses rows by client_id, so it is minted once and never touched again, a new one would
            // fork the job on the phone.
            if (! $job->exists) {
                $job->client_id = (string) Str::uuid();
            }

            // A job the contractor already closed out stays closed. More in docs/internal/audit/ContractorJobLinker.md.
            $keepCompleted = $job->exists && $job->status === 'completed';

            $job->fill(array_filter([
                'app_customer_id' => $this->appCustomerId($appointment),
                'status' => $keepCompleted ? 'completed' : $this->status($appointment),
                'service_title' => $appointment->service_title
                    ?? $appointment->listing->title
                    ?? 'Appointment',
                'service_description' => $appointment->service_description,
                'address' => $appointment->service_address
                    ?? $appointment->details
                    ?? $appointment->getMeta('address'),
                'scheduled_at' => $appointment->scheduled_at,
                'duration_minutes' => $appointment->time_estimate_minutes,
                'price_min' => $appointment->price_min,
                'price_max' => $appointment->price_max,
                'updated_at_ms' => now()->valueOf(),
            ], fn (mixed $v): bool => $v !== null));
            $job->save();

            return $job;
        } catch (Throwable $throwable) {
            // A booking must never fail because its job row didn't materialize.
            Log::warning('[ContractorJobLinker] skipped: '.$throwable->getMessage(), [
                'appointment' => $appointment->id,
            ]);

            return null;
        }
    }

    /**
     * The app's own customer list is keyed by phone, not by CRM id, so the job
     * lands under the right person on the device when they already exist there.
     */
    private function appCustomerId(Appointment $appointment): ?int
    {
        $digits = preg_replace('/\D/', '', $appointment->customer->phone_e164 ?? $appointment->contact_phone ?? '') ?? '';
        $ownerId = Typed::id($appointment->company?->owner_id);
        if ($ownerId === null || strlen($digits) < 10) {
            return null;
        }

        return Typed::intOrNull(AppCustomer::query()->where('user_id', $ownerId)
            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone,'+',''),'-',''),' ',''),'()','') LIKE ?", ['%'.substr($digits, -10)])
            ->value('id'));
    }

    private function status(Appointment $appointment): string
    {
        return match ((string) $appointment->status) {
            'completed', 'work_complete' => 'completed',
            'cancelled', 'declined' => 'cancelled',
            'in_progress', 'work_started', 'on_route' => 'inProgress',
            default => 'scheduled',
        };
    }
}
