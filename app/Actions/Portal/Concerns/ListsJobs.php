<?php

declare(strict_types=1);

namespace App\Actions\Portal\Concerns;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** The job rows the portal's lists share: one company's jobs, each with its time, price and customer. */
trait ListsJobs
{
    /** @return Builder<Appointment> */
    private function jobsOf(int $companyId): Builder
    {
        return Appointment::query()->where('company_id', $companyId);
    }

    /**
     * @param  Collection<int, Appointment>  $jobs
     * @param  (callable(Appointment): array<string, mixed>)|null  $extra
     * @return list<array<string, mixed>>
     */
    private function rows(Collection $jobs, ?callable $extra = null): array
    {
        $rows = [];
        foreach ($jobs as $job) {
            $rows[] = [...$this->job($job), ...($extra === null ? [] : $extra($job))];
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function job(Appointment $job): array
    {
        return [
            'id' => $job->id,
            'scheduled_at' => $job->scheduled_at?->toIso8601String(),
            'status' => $job->status,
            'earlier_today' => $job->isEarlierToday(),
            'price' => is_numeric($job->price) ? (float) $job->price : null,
            'title' => $job->display_service_title,
            // A job booked by text is filed under the pro, and its customer is the CRM record.
            'customer' => $job->customerLabel(),
        ];
    }
}
