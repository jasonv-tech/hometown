<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Models\Appointment;
use App\Models\Company;
use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A pro puts a job on their own calendar. Two tabs booking the same hour take turns on the company row, as the
 * rescheduler does, and the second one finds the first one's job there. Returns null when the hour is taken by then.
 * More in docs/internal/audit/PutAJobOnTheProsCalendarAction.md.
 */
final readonly class PutAJobOnTheProsCalendarAction
{
    public function __construct(private AvailabilityService $availability) {}

    /** @param  array<string, mixed>  $attributes */
    public function execute(Company $company, array $attributes, Carbon $start, int $minutes): ?Appointment
    {
        $start = $start->copy()->utc();

        return DB::transaction(function () use ($company, $attributes, $start, $minutes): ?Appointment {
            DB::table('companies')->where('id', $company->id)->lockForUpdate()->first();
            $taken = $this->availability->hasConflict(
                $company->id, $start, $start->copy()->addMinutes($minutes),
                respectWorkingHours: false, includeExternalCalendars: false,
            );
            if ($taken) {
                return null;
            }

            $appointment = new Appointment;
            $appointment->fill([...$attributes, 'company_id' => $company->id, 'scheduled_at' => $start, 'time_estimate_minutes' => $minutes])->save();
            $this->availability->availabilityRowFor($company->id, $start, lock: true)
                ?->markAsBusy($start->toIso8601String(), $minutes, $appointment->id);

            return $appointment;
        });
    }
}
