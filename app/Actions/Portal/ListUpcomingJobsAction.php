<?php

declare(strict_types=1);

namespace App\Actions\Portal;

use App\Actions\Portal\Concerns\ListsJobs;
use App\Models\Appointment;
use App\Models\Company;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use Illuminate\Database\Eloquent\Builder;

final readonly class ListUpcomingJobsAction
{
    use ListsJobs;

    public function __construct(private AppointmentNotifier $notices) {}

    /** @return list<array<string, mixed>> what is ahead in the next five days where the business is, and anything under way now */
    public function execute(Company $company): array
    {
        $horizon = today(Timezone::BUSINESS)->addDays(5)->utc();
        $jobs = $this->jobsOf($company->id)->stillToCome()
            ->where(static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->whereIn('status', Appointment::UNDER_WAY)->orWhere('scheduled_at', '<', $horizon))
            ->withWhoItIsFor()->orderBy('scheduled_at')->limit(50)->get();
        // A customer who replied STOP is called about their job, not texted.
        $reach = $this->notices->reach($jobs);

        return $this->rows($jobs, static fn (Appointment $job): array => ['texts_off' => $reach[$job->id]['texts_off'] ?? false]);
    }
}
