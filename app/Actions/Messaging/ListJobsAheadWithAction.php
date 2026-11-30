<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The pro's jobs still ahead for the person on this number, filed under the pro and theirs by the number. */
final readonly class ListJobsAheadWithAction
{
    /**
     * The pro's jobs still ahead for the person on this number, filed under the pro and theirs by the number.
     *
     * @return Collection<int, Appointment>
     */
    public function execute(ChatThread $thread, string $phone): Collection
    {
        $proId = $thread->metaId('sms_contractor_user_id');
        $rows = Appointment::query()
            ->whereIn('company_id', Company::query()->select('id')->where('owner_id', $proId))
            ->where('user_id', $proId)
            ->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->where('contact_phone', $phone)
                ->orWhereIn('customer_id', Customer::query()->select('id')->where('phone_e164', $phone)))
            ->ahead()
            ->orderBy('scheduled_at')
            ->get();
        // Appointment's scopes carry no types yet, so the rows are narrowed to appointments here.
        $jobs = [];
        foreach ($rows as $job) {
            if ($job instanceof Appointment) {
                $jobs[] = $job;
            }
        }

        return collect($jobs);
    }
}
