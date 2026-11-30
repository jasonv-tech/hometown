<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\AppointmentHistory;
use App\Models\Company;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use LogicException;
use Override;
use Tests\TestCase;

/**
 * The client's home said "You have a service booked" for a date nine days past:
 * an appointment the pro never closed stayed "scheduled" and counted as next.
 */
final class APastAppointmentIsNotNextTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    /** @var array<string, Appointment> */
    private array $appointments = [];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // 11:00 in Mississippi.
        $this->travelTo(Date::parse('2026-09-25 11:00', Timezone::BUSINESS));
        $this->customer = User::create([
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        foreach ([
            'left open' => ['2026-09-16 14:00', 'scheduled'],
            'this morning' => ['2026-09-25 08:00', 'scheduled'],
            'tomorrow' => ['2026-09-26 09:00', 'scheduled'],
            'under way since yesterday' => ['2026-09-24 09:00', 'in_progress'],
        ] as $name => [$at, $status]) {
            $this->appointments[$name] = Appointment::create([
                'company_id' => $company->id, 'user_id' => $this->customer->id, 'status' => $status,
                // Stored in UTC, as bookings store it.
                'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => $name,
            ]);
        }
    }

    public function test_the_home_page_counts_only_what_is_still_ahead(): void
    {
        $response = $this->actingAs($this->customer)->get('/portal/client')->assertOk();

        $this->assertSame(['This morning', 'Tomorrow', 'Under way since yesterday'], $this->names($this->arr($response->viewData('upcoming'))));
        // The count beside the list is the same list, not every booking still marked scheduled.
        $this->assertSame(3, data_get($response->viewData('stats'), 'upcoming'));
        // Each job reaches the page as a card, never as the whole row with its internal columns.
        $this->assertSame(['id', 'status', 'title', 'scheduled_at', 'price', 'price_min', 'price_max', 'rating', 'did_not_happen', 'company'], array_keys($this->arr($this->viewed($response, 'upcoming')->first())));
    }

    /** At 9 p.m. in Mississippi the day in UTC is already tomorrow; this morning's job is still today's. */
    public function test_in_the_evening_this_mornings_job_is_still_todays(): void
    {
        $this->travelTo(Date::parse('2026-09-25 21:00', Timezone::BUSINESS));

        $home = $this->actingAs($this->customer)->get('/portal/client')->assertOk();
        $list = $this->actingAs($this->customer)->get('/portal/client/appointments')->assertOk();

        $this->assertSame(['This morning', 'Tomorrow', 'Under way since yesterday'], $this->names($this->arr($home->viewData('upcoming'))));
        $this->assertSame(['This morning', 'Tomorrow', 'Under way since yesterday'], $this->names($this->arr($list->viewData('active'))));
        $this->assertSame(['Left open'], $this->names($this->arr($list->viewData('pastDue'))));
    }

    public function test_the_appointments_page_keeps_the_one_left_open_apart(): void
    {
        $response = $this->actingAs($this->customer)->get('/portal/client/appointments')->assertOk();

        $this->assertSame(['This morning', 'Tomorrow', 'Under way since yesterday'], $this->names($this->arr($response->viewData('active'))));
        $this->assertSame(['Left open'], $this->names($this->arr($response->viewData('pastDue'))));
    }

    /**
     * The job's page asked "The visit didn't happen?" by the browser's clock, from the
     * hour it passed, while the pro was told by the day in Mississippi. One rule now.
     */
    public function test_the_job_page_says_past_due_by_the_same_rule_as_the_lists(): void
    {
        $this->actingAs($this->customer);

        $left = $this->get('/portal/client/appointments/'.$this->appointment('left open')->id)->assertOk()->viewData('appointment');
        $morning = $this->get('/portal/client/appointments/'.$this->appointment('this morning')->id)->assertOk()->viewData('appointment');

        $this->assertTrue(data_get($left, 'past_due'));
        // 8:00 this morning, and it is 11:00: its day has not passed yet.
        $this->assertFalse(data_get($morning, 'past_due'));
    }

    /** Homie moves a job by writing "rescheduled"; a request the pro has not confirmed is "pending". Both are ahead. */
    public function test_a_moved_job_and_an_unconfirmed_request_are_still_ahead(): void
    {
        $company = $this->appointment('tomorrow')->company_id;
        foreach (['moved to Monday' => ['2026-09-28 10:00', 'rescheduled'], 'waiting on the pro' => ['2026-09-29 10:00', 'pending']] as $name => [$at, $status]) {
            Appointment::create([
                'company_id' => $company, 'user_id' => $this->customer->id, 'status' => $status,
                'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => $name,
            ]);
        }

        $active = $this->actingAs($this->customer)->get('/portal/client/appointments')->assertOk()->viewData('active');

        $this->assertContains('Moved to Monday', $this->names($this->arr($active)));
        $this->assertContains('Waiting on the pro', $this->names($this->arr($active)));
    }

    /** "Completed, 2 weeks ago" for a job closed this morning: the feed counted from the visit's hour. */
    public function test_a_finished_job_says_when_it_was_marked_done(): void
    {
        $job = $this->appointment('left open');
        $this->travelTo(Date::parse('2026-09-25 09:30', Timezone::BUSINESS));
        $job->update(['status' => 'completed']);
        AppointmentHistory::create(['appointment_id' => $job->id, 'status' => 'completed', 'note' => 'Done']);
        $this->travelTo(Date::parse('2026-09-25 11:00', Timezone::BUSINESS));

        $done = collect($this->arr($this->actingAs($this->customer)->get('/portal/client')->assertOk()->viewData('recentCompleted')))->firstWhere('id', $job->id);

        $this->assertSame(Date::parse('2026-09-25 09:30', Timezone::BUSINESS)->utc()->toIso8601String(), data_get($done, 'completed_at'));
    }

    /**
     * @param  iterable<array-key, mixed>  $appointments
     * @return list<mixed>
     */
    private function names(iterable $appointments): array
    {
        return array_values(collect($appointments)->map(fn (mixed $a): mixed => data_get($a, 'title', data_get($a, 'service_title')))->sort()->all());
    }

    private function appointment(string $name): Appointment
    {
        return $this->appointments[$name] ?? throw new LogicException("No appointment named {$name} in this test.");
    }
}
