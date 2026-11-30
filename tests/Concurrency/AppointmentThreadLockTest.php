<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Chat\OpenAppointmentThreadAction;
use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * The customer opens the job's page while the pro sends the first message: both ask for the job's conversation at once.
 * More in docs/internal/audit/AppointmentThreadLockTest.md.
 */
final class AppointmentThreadLockTest extends ConcurrencyTestCase
{
    /**
     * The second caller is put between the first one's read of the job and its
     * write of the thread, which is where the lock matters: without it, the
     * second makes a thread the first cannot see and the job ends up with two.
     */
    public function test_a_second_caller_waits_between_the_first_ones_read_and_write(): void
    {
        $appointment = $this->appointment();
        $open = resolve(OpenAppointmentThreadAction::class);
        $default = DB::getDefaultConnection();
        $secondWaited = null;

        Event::listen(QueryExecuted::class, function (QueryExecuted $query) use ($appointment, $open, $default, &$secondWaited): void {
            if ($secondWaited !== null || $query->connectionName !== $default || ! str_contains($query->sql, 'from `appointments`')) {
                return;
            }

            $secondWaited = false;

            DB::setDefaultConnection(self::OTHER);
            try {
                DB::connection(self::OTHER)->transaction(fn (): ChatThread => $open->execute($appointment));
            } catch (Throwable $throwable) {
                $secondWaited = $this->causedByConcurrencyError($throwable) ? true : throw $throwable;
            } finally {
                DB::setDefaultConnection($default);
            }
        });

        $open->execute($appointment);

        $this->assertTrue($secondWaited, "the second caller walked in between the first one's read and its write");
        $this->assertSame(1, ChatThread::where('appointment_id', $appointment->id)->count());
    }

    public function test_the_second_caller_finds_the_first_ones_thread(): void
    {
        $appointment = $this->appointment();
        $open = resolve(OpenAppointmentThreadAction::class);

        $first = $open->execute($appointment);
        $second = $open->execute($appointment);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, ChatThread::where('appointment_id', $appointment->id)->count());
        $this->assertEqualsCanonicalizing(
            [$appointment->user_id, $appointment->company?->owner_id],
            $first->participants()->pluck('user_id')->all(),
        );
    }

    private function appointment(): Appointment
    {
        $person = fn (string $name): User => User::create([
            'first_name' => $name, 'last_name' => 'Test', 'email' => uniqid(strtolower($name)).'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $person('Dana')->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);

        return Appointment::create([
            'company_id' => $company->id, 'user_id' => $person('Maria')->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDay(), 'service_title' => 'Gate repair',
        ]);
    }
}
