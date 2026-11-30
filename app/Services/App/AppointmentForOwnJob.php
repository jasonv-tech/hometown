<?php

declare(strict_types=1);

namespace App\Services\App;

use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Services\ContractorJobLinker;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Give a job the contractor booked themselves a real appointment, so it can be referred to another pro. More in
 * docs/internal/audit/AppointmentForOwnJob.md.
 */
class AppointmentForOwnJob
{
    /**
     * The appointment for this job, creating it if the job earns one. Returns null when the job is not the kind that
     * gets one, that is the normal, quiet case and not a failure.
     */
    public function ensureFor(AppJob $job, User $contractor): ?Appointment
    {
        if (($job->appointment_id ?? 0) !== 0) {
            return $job->appointment;
        }

        if ($job->status !== 'scheduled' || $job->scheduled_at === null) {
            return null;
        }

        $company = $contractor->companies()->where('is_admin', false)->first();
        if (($company === null)) {
            return null;
        }

        try {
            return DB::transaction(fn (): Appointment => $this->book($job, $company));
        } catch (Throwable $throwable) {
            // A job that syncs is worth more than an appointment that does not.
            // Log it and let the job stand; the contractor keeps their work and
            // only loses the referral button.
            Log::warning('[AppointmentForOwnJob] could not book', [
                'job' => $job->id,
                'error' => $throwable->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Creating an appointment fires AppointmentObserver::created, which hands it to ContractorJobLinker. The linker keys
     * on (user_id, appointment_id), and at that instant THIS job does not carry the id yet. More in
     * docs/internal/audit/AppointmentForOwnJob.md.
     */
    private function book(AppJob $job, Company $company): Appointment
    {
        // Creating an appointment fires AppointmentObserver::created, which hands it to ContractorJobLinker.
        // The linker keys on (user_id, appointment_id), and at that instant THIS job does not carry the id yet,
        // because the line that writes it is the next one. More in docs/internal/audit/AppointmentForOwnJob.md.
        $appointment = new Appointment([
            'user_id' => $this->clientFor($job, (int) $company->id)->id,
            'company_id' => $company->id,
            'service_title' => $job->service_title,
            'service_description' => $job->service_description,
            'service_address' => $job->address,
            'details' => (Typed::filled($job->notes) ?? $job->service_description),
            'scheduled_at' => $job->scheduled_at,
            'time_estimate_minutes' => $job->duration_minutes,
            'price_min' => $job->price_min,
            'price_max' => $job->price_max,
            'status' => 'scheduled',
            // The contractor booked it themselves, so there is nobody
            // left to accept it. Same reasoning as a portal project.
            'accepted_at' => now(),
        ]);
        Appointment::withoutEvents(static fn (): bool => $appointment->save());

        $job->forceFill([
            'appointment_id' => $appointment->id,
            // The phone pulls with `updated_at_ms > since`. Leaving it at whatever the device sent on create
            // meant the id could sit here forever and "Refer this job" never appear on the very device that
            // asked for it.
            'updated_at_ms' => now()->valueOf(),
        ])->save();

        resolve(ContractorJobLinker::class)->link($appointment);

        return $appointment;

    }

    /**
     * Who the appointment belongs to. An appointment needs a user_id, and a job booked from a text thread often has
     * only a name and a phone. Mirrors the portal's project flow: a real account when one matches the email, otherwise
     * a per-company off-platform placeholder rather than a new user per job.
     */
    private function clientFor(AppJob $job, int $companyId): User
    {
        $customer = AppCustomer::query()->find($job->app_customer_id ?? 0);

        $email = strtolower(trim((string) ($customer->email ?? '')));

        if ($email !== '') {
            $existing = User::where('email', $email)->first();
            if ($existing !== null) {
                return $existing;
            }

            return User::create([
                'email' => $email,
                // Only the name the pro gave: the customer's page read "Owen Client" for an Owen.
                'first_name' => Typed::filled($customer?->first_name),
                'last_name' => Typed::filled($customer?->last_name),
                'phone' => $customer?->phone,
                'password' => bcrypt(Str::random(40)),
                'role' => 'user',
                'is_contractor' => false,
            ]);
        }

        return User::firstOrCreate(
            ['email' => 'offplatform+company'.$companyId.'@hometown.local'],
            [
                'first_name' => 'Off-platform',
                'last_name' => 'Client',
                'password' => bcrypt(Str::random(40)),
                'role' => 'user',
                'is_contractor' => false,
                'is_active' => false,
            ],
        );
    }
}
