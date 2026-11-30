<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\Support\Expect;
use Throwable;

/**
 * "Cancel" clicked twice, or a cancel beside a "done": the action read the status and wrote without a lock, so both
 * went through and the customer heard twice, or a finished job was written over. The appointment row is locked first:
 * the second waits, then finds it cancelled.
 */
final class AJobIsCancelledOnceTest extends ConcurrencyTestCase
{
    public function test_the_second_cancel_waits_and_the_customer_hears_once(): void
    {
        $told = 0;
        $notices = Mockery::mock(AppointmentNotifier::class)->shouldIgnoreMissing();
        Expect::on($notices, 'notifyCancelled')->andReturnUsing(function () use (&$told): void {
            $told++;
        });
        $this->instance(AppointmentNotifier::class, $notices);
        $pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Test', 'email' => uniqid('dana').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $job = Appointment::create(['company_id' => $company->id, 'user_id' => $pro->id, 'status' => 'scheduled', 'scheduled_at' => now()->addDays(3), 'service_title' => 'Gate repair']);
        $cancel = resolve(CancelAppointmentAction::class);
        $default = DB::getDefaultConnection();
        $secondWaited = null;

        // The second cancel comes right after the first one has locked the job and read it.
        Event::listen(QueryExecuted::class, function (QueryExecuted $query) use ($cancel, $job, $pro, $default, &$secondWaited): void {
            if ($secondWaited !== null || $query->connectionName !== $default || ! str_contains($query->sql, 'from `appointments`') || ! str_contains($query->sql, 'for update')) {
                return;
            }

            $secondWaited = false;

            DB::setDefaultConnection(self::OTHER);
            try {
                $cancel->execute($job->id, $pro);
            } catch (Throwable $throwable) {
                $secondWaited = $this->causedByConcurrencyError($throwable) ? true : throw $throwable;
            } finally {
                DB::setDefaultConnection($default);
            }
        });

        $cancel->execute($job->id, $pro);

        $this->assertTrue($secondWaited, 'the second cancel went through beside the first');
        $this->assertSame('cancelled', $job->refresh()->status);
        $this->assertSame(1, $told);
    }
}
