<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AppJob;
use App\Models\Appointment;
use App\Services\ContractorJobLinker;
use Illuminate\Console\Command;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Gives already-booked appointments the job row they never got. Only bookings made through the web controller were
 * linked, so everything the assistant booked by text landed on the phone read-only. New bookings are covered by {@see
 * \App\Observers\AppointmentObserver}; this catches up the ones already on the books.
 */
class BackfillContractorJobs extends Command
{
    protected $signature = 'appointments:backfill-jobs
        {--apply : Write the job rows; otherwise only report}
        {--user= : Limit to one contractor id}';

    protected $description = 'Create the missing contractor job row for existing appointments';

    public function handle(ContractorJobLinker $linker): int
    {
        $apply = (bool) $this->option('apply');

        $appointments = $this->unlinkedAppointments();

        $this->info(($apply ? 'Linking ' : 'Dry run over ').$appointments->count().' appointment(s)');

        $done = 0;
        $skipped = 0;

        foreach ($appointments as $appointment) {
            $owner = $appointment->company?->owner;
            if (($owner === null)) {
                $skipped++;

                continue;
            }

            $this->line(sprintf(
                '  #%d %s — %s (%s)',
                $appointment->id,
                $appointment->scheduled_at?->format('M j, Y g:i A') ?? 'no date',
                $appointment->service_title ?? 'Appointment',
                $owner->email,
            ));
            $done += ! $apply || $linker->link($appointment) instanceof AppJob ? 1 : 0;
        }

        $this->info("Linked: {$done} | no contractor: {$skipped}");
        if (! $apply && $done > 0) {
            $this->comment('Re-run with --apply to write these.');
        }

        return self::SUCCESS;
    }

    /**
     * Jobs not called off and not on a pro's phone yet, of one pro when --user names them.
     *
     * @return Collection<int, Appointment>
     */
    private function unlinkedAppointments(): Collection
    {
        $linked = AppJob::whereNotNull('appointment_id')->pluck('appointment_id')->all();

        return Appointment::with('company.owner')
            ->whereNotIn('id', $linked !== [] ? $linked : [0])
            ->whereNotIn('status', ['cancelled', 'declined'])
            ->when($this->option('user'), fn (Builder $q, string $id): Builder => $q->whereHas(
                'company', fn (Builder $c): Builder => $c->where('owner_id', $id),
            ))
            ->orderBy('id')
            ->get();
    }
}
