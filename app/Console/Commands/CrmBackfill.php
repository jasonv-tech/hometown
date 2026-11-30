<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\CustomerLifecycleStage;
use App\Models\ActivityEntry;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CrmBackfill extends Command
{
    protected $signature = 'crm:backfill
        {--dry-run : Show what would be created without writing}
        {--batch-size=200 : Number of records per chunk}
        {--resume-from=0 : Resume from this appointment ID}';

    protected $description = 'Backfill CRM customers from existing appointments/invoices. Idempotent, chunked, resumable.';

    private int $created = 0;

    private int $skipped = 0;

    private int $activities = 0;

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $batchSize = (int) $this->option('batch-size');
        $resumeFrom = (int) $this->option('resume-from');

        $this->info($dryRun ? '=== DRY RUN ===' : '=== BACKFILL START ===');

        Appointment::query()
            ->whereNotNull('company_id')
            ->whereNotNull('user_id')
            ->where('id', '>', $resumeFrom)
            ->select(['id', 'user_id', 'company_id', 'created_at', 'scheduled_at', 'status'])
            ->with(['user:id,first_name,last_name,email,phone'])
            ->orderBy('id')
            ->chunk($batchSize, function (Collection $appointments) use ($dryRun): void {
                foreach ($appointments as $appointment) {
                    $this->processAppointment($appointment, $dryRun);
                }

                $this->info('Processed up to appointment #'.($appointments->last()->id ?? 0)." — created: {$this->created}, skipped: {$this->skipped}");
            });

        $this->newLine();
        $this->info("=== DONE === Created: {$this->created} | Skipped: {$this->skipped} | Activity entries: {$this->activities}");

        return Command::SUCCESS;
    }

    private function processAppointment(Appointment $appointment, bool $dryRun): void
    {
        $existing = Customer::where('company_id', $appointment->company_id)
            ->where('user_id', $appointment->user_id)
            ->first();

        if ($existing !== null) {
            if (! $dryRun) {
                $existing->timestamps = false;
                $existing->update([
                    'last_job_at' => $this->latest($existing->last_job_at, $appointment->scheduled_at),
                    'last_contact_at' => $this->latest($existing->last_contact_at, $appointment->created_at),
                ]);

                $appointment->timestamps = false;
                $appointment->update(['customer_id' => $existing->id]);
            }

            $this->skipped++;

            return;
        }

        if ($dryRun) {
            $this->created++;

            return;
        }

        $user = $appointment->user;
        if (($user === null)) {
            $this->skipped++;

            return;
        }

        $this->createCustomerFor($appointment, $user);

        $this->created++;
    }

    /** A customer for the job's account, with the job filed under it. */
    private function createCustomerFor(Appointment $appointment, User $user): void
    {
        DB::transaction(function () use ($appointment, $user): void {
            $customer = Customer::create([
                'company_id' => $appointment->company_id,
                'user_id' => $user->id,
                'first_name' => $user->first_name ?? 'Unknown',
                'last_name' => $user->last_name,
                'email' => $user->email,
                'phone_e164' => $user->phone,
                'lifecycle_stage' => CustomerLifecycleStage::Active->value,
                'source' => 'backfill',
                'source_ref' => "backfill:appointment:{$appointment->id}",
                'first_hired_at' => $appointment->scheduled_at,
                'last_contact_at' => $appointment->created_at,
                'last_job_at' => $appointment->scheduled_at,
            ]);

            $appointment->timestamps = false;
            $appointment->update(['customer_id' => $customer->id]);

            ActivityEntry::create([
                'company_id' => $appointment->company_id,
                'subject_type' => 'customer',
                'subject_id' => $customer->id,
                'actor_type' => 'system',
                'kind' => 'customer.backfilled',
                'summary' => "Backfilled from appointment #{$appointment->id}",
                'payload' => ['appointment_id' => $appointment->id],
                'occurred_at' => $customer->created_at,
            ]);
            $this->activities++;
        });
    }

    private function latest(mixed $a, mixed $b): mixed
    {
        if (! Typed::given($a)) {
            return $b;
        }

        if (! Typed::given($b)) {
            return $a;
        }

        return $a > $b ? $a : $b;
    }
}
