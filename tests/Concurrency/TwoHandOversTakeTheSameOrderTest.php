<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Appointments\HandOverAppointmentAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;

/**
 * A hand-over locked only the business the job was leaving. Two jobs passed the opposite ways at once, one from X to Y
 * and one from Y to X, each held a calendar the other needed next: MariaDB kills one of them as a deadlock and that
 * person gets an error. Both businesses are now taken first, lowest id first, so crossing hand-overs queue instead.
 */
final class TwoHandOversTakeTheSameOrderTest extends ConcurrencyTestCase
{
    public function test_both_businesses_are_locked_lowest_first_before_the_job(): void
    {
        $low = $this->business('Dana');
        $high = $this->business('Luis');
        $customer = User::create([
            'first_name' => 'Maria', 'last_name' => 'Test', 'email' => uniqid('maria').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $job = Appointment::create([
            'company_id' => $high->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3), 'service_title' => 'Gate repair',
        ]);

        $locks = [];
        Event::listen(QueryExecuted::class, function (QueryExecuted $query) use (&$locks): void {
            if (str_contains($query->sql, 'for update')) {
                $locks[] = [$query->sql, $query->bindings];
            }
        });

        resolve(HandOverAppointmentAction::class)->execute($job, $low);

        [$sql, $bindings] = $locks[0] ?? ['', []];
        $this->assertStringContainsString('from `companies`', $sql);
        $this->assertStringContainsString('order by `id` asc', $sql);
        $this->assertEqualsCanonicalizing([$low->id, $high->id], $bindings);
        $this->assertStringContainsString('from `appointments`', Typed::string(data_get($locks, '1.0')));
        $this->assertSame($low->id, $job->refresh()->company_id);
    }

    private function business(string $name): Company
    {
        $owner = User::create([
            'first_name' => $name, 'last_name' => 'Test', 'email' => uniqid(strtolower($name)).'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);

        return Company::create(['owner_id' => $owner->id, 'name' => "{$name} Fence", 'is_active' => true]);
    }
}
