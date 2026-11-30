<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Appointments\PutAJobOnTheProsCalendarAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * A pro books two jobs into one hour from two tabs. The booking locks the company row before it looks at the hour, so
 * the second tab waits and then finds the first job there. Without the lock both see the hour free and both jobs land
 * in it.
 */
final class TheSameHourIsBookedOnceTest extends ConcurrencyTestCase
{
    public function test_the_second_tab_waits_between_the_first_ones_look_and_its_booking(): void
    {
        $pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Test', 'email' => uniqid('dana').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        ProviderAvailability::create([
            'company_id' => $company->id, 'date' => null, 'slots' => [['start' => '08:00', 'end' => '18:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);
        $book = resolve(PutAJobOnTheProsCalendarAction::class);
        $start = Date::parse('2026-10-06 15:00:00', 'UTC');
        $job = fn (string $title): array => ['user_id' => $pro->id, 'service_title' => $title, 'status' => 'scheduled'];
        $default = DB::getDefaultConnection();
        $secondWaited = null;

        // The second tab is put right after the first one's look at the hour, before its insert.
        Event::listen(QueryExecuted::class, function (QueryExecuted $query) use ($book, $company, $job, $start, $default, &$secondWaited): void {
            if ($secondWaited !== null || $query->connectionName !== $default || ! str_contains($query->sql, 'from `appointments`')) {
                return;
            }

            $secondWaited = false;

            DB::setDefaultConnection(self::OTHER);
            try {
                $book->execute($company, $job('Deck stain'), $start, 60);
            } catch (Throwable $throwable) {
                $secondWaited = $this->causedByConcurrencyError($throwable) ? true : throw $throwable;
            } finally {
                DB::setDefaultConnection($default);
            }
        });

        // Without the lock the two collide, and the first tab can be the one refused.
        try {
            $first = $book->execute($company, $job('Gate repair'), $start, 60);
        } catch (Throwable $throwable) {
            $first = null;
            $this->assertFalse($this->causedByConcurrencyError($throwable), 'the first tab was refused its own booking: '.$throwable->getMessage());
            throw $throwable;
        }

        $this->assertTrue($secondWaited, "the second tab walked in between the first one's look and its booking");
        $this->assertInstanceOf(Appointment::class, $first);
        $this->assertSame(['Gate repair'], Appointment::where('company_id', $company->id)->pluck('service_title')->all());
        // Once the first is in, the hour is taken for anyone who asks.
        $this->assertNull($book->execute($company, $job('Deck stain'), $start->copy()->addMinutes(30), 60));
    }
}
