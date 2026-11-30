<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Enums\ActivityActorType;
use App\Models\ActivityEntry;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\CrmNote;
use App\Models\Customer;
use App\Models\Listing;
use App\Models\Quote;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The pro's page for one customer: who they are, their jobs, their quotes and
 * payments, and the pro's private notes.
 */
final class TheContractorsCustomerPageTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    private Customer $customer;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
            'is_contractor' => true, 'active_profile' => 'contractor',
        ]);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->customer = Customer::create(['company_id' => $this->company->id, 'first_name' => 'Maria', 'last_name' => 'Lopez', 'lifecycle_stage' => 'lead']);
    }

    /** The page printed `full_name`, which the model never sent: no name anywhere on it. */
    public function test_the_page_names_the_customer_and_lists_their_jobs(): void
    {
        Appointment::create([
            'company_id' => $this->company->id, 'customer_id' => $this->customer->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDay(), 'service_title' => 'Gate repair', 'price' => 180,
        ]);

        $page = $this->actingAs($this->pro)->get("/portal/contractor/customers/{$this->customer->id}")->assertOk();

        $this->assertSame('Maria Lopez', data_get($page->viewData('customer'), 'full_name'));
        $job = $this->viewed($page, 'appointments')->sole();
        $this->assertSame(['id', 'service_title', 'status', 'scheduled_at', 'price', 'past_due', 'earlier_today'], array_keys($this->arr($job)));
        $this->assertSame('Gate repair', data_get($job, 'service_title'));
        $this->assertEqualsWithDelta(180.0, data_get($job, 'price'), PHP_FLOAT_EPSILON);
        $this->assertFalse(data_get($job, 'past_due'));
    }

    /** A job booked from a listing has no title of its own, and the page named it "Job". */
    public function test_a_job_booked_from_a_listing_is_named_after_it(): void
    {
        $listing = Listing::create(['company_id' => $this->company->id, 'title' => 'Fence repair', 'price' => 180]);
        Appointment::create([
            'company_id' => $this->company->id, 'customer_id' => $this->customer->id, 'user_id' => User::factory()->create()->id,
            'listing_id' => $listing->id, 'status' => 'scheduled', 'scheduled_at' => now()->addDay(),
        ]);

        $page = $this->actingAs($this->pro)->get("/portal/contractor/customers/{$this->customer->id}")->assertOk();

        $this->assertSame('Fence repair', data_get($this->viewed($page, 'appointments')->sole(), 'service_title'));
    }

    /** @return Iterator<string, array{string}> */
    public static function clocks(): Iterator
    {
        // At 9 p.m. in Mississippi the day in UTC is already tomorrow.
        yield 'afternoon' => ['15:00'];
        yield 'evening' => ['21:00'];
    }

    /**
     * "Past due" on the customer page, "To close" on the jobs list: one job read two ways. For the pro a
     * job is to close once its hour has passed (at 2 PM, this morning's read as coming up and nothing
     * asked how it went); for the customer, once its day has, so a pro running late is not "a no-show".
     */
    #[DataProvider('clocks')]
    public function test_a_job_is_to_close_for_the_pro_once_its_hour_has_passed_and_for_the_customer_once_its_day_has(string $clock): void
    {
        $this->travelTo(Date::parse("2026-09-25 {$clock}", Timezone::BUSINESS));
        $job = fn (string $at): Appointment => Appointment::create([
            'company_id' => $this->company->id, 'customer_id' => $this->customer->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => "Job {$at}",
        ]);
        $thisMorning = $job('2026-09-25 09:00');
        $yesterday = $job('2026-09-24 09:00');
        $tonight = $job('2026-09-25 22:30');

        // The customer's rule: by the business's day, even when UTC has moved on.
        $this->assertFalse($thisMorning->isPastDue());
        $this->assertTrue($yesterday->isPastDue());
        $this->assertSame([$yesterday->id], Appointment::pastDue()->pluck('id')->all());
        // The pro's: by the hour.
        $this->assertTrue($thisMorning->isToClose());
        $this->assertFalse($tonight->isToClose());
        $this->assertEqualsCanonicalizing([$thisMorning->id, $yesterday->id], Appointment::toClose()->pluck('id')->all());

        $jobs = collect($this->arr($this->actingAs($this->pro)->get("/portal/contractor/customers/{$this->customer->id}")->viewData('appointments')));
        $this->assertEqualsCanonicalizing([$thisMorning->id, $yesterday->id], $jobs->where('past_due', true)->pluck('id')->values()->all());
    }

    /** Quote and payment events are logged on the quote and the payment, not on the customer. */
    public function test_the_activity_tells_the_customers_whole_story(): void
    {
        $quote = Quote::create(['company_id' => $this->company->id, 'customer_id' => $this->customer->id, 'number' => 'Q-1', 'status' => 'sent', 'total_cents' => 180000]);
        $this->log('customer', $this->customer->id, 'customer.created', 'Customer added', 30);
        $this->log('quote', $quote->id, 'quote.sent', 'Quote Q-1 sent to customer', 20);
        $this->log('customer', $this->customer->id, 'ai.health_score.updated', 'Health score updated', 10);

        $timeline = $this->viewed($this->actingAs($this->pro)->get("/portal/contractor/customers/{$this->customer->id}")->assertOk(), 'timeline');

        $this->assertSame(['Quote Q-1 sent to customer', 'Customer added'], $timeline->pluck('summary')->all());
    }

    public function test_a_note_is_saved_for_the_pros_own_customer_only(): void
    {
        $this->actingAs($this->pro)
            ->postJson("/portal/contractor/customers/{$this->customer->id}/notes", ['body' => '  Gate code 4411, big dog.  '])
            ->assertCreated()
            ->assertJsonPath('note.body', 'Gate code 4411, big dog.')
            ->assertJsonPath('note.author', 'Dana Whitfield');

        $this->assertSame('customer', CrmNote::sole()->subject_type);
        $this->assertSame(['Gate code 4411, big dog.'], $this->viewed($this->actingAs($this->pro)->get("/portal/contractor/customers/{$this->customer->id}"), 'notes')->pluck('body')->all());

        $stranger = Customer::create(['company_id' => Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Other Co', 'is_active' => true])->id, 'first_name' => 'Ana']);
        $this->actingAs($this->pro)->postJson("/portal/contractor/customers/{$stranger->id}/notes", ['body' => 'Hi'])->assertNotFound();
        $this->assertSame(1, CrmNote::count());
    }

    /** Every customer stayed a "Lead" whatever their jobs said, so the list called 101 people leads. */
    public function test_the_customers_stage_follows_their_jobs(): void
    {
        $job = Appointment::create([
            'company_id' => $this->company->id, 'customer_id' => $this->customer->id, 'user_id' => User::factory()->create()->id,
            'status' => 'scheduled', 'scheduled_at' => now()->addDay(), 'service_title' => 'Gate repair',
        ]);
        $this->assertSame('active', $this->customer->refresh()->lifecycle_stage->value);
        $this->assertSame('Job booked', $this->customer->refresh()->lifecycle_stage->label());

        $job->update(['status' => 'completed']);
        $this->assertSame('customer', $this->customer->refresh()->lifecycle_stage->value);

        // A past customer who books again has a job booked: "Past customer" sat beside next week's job,
        // and "With a job booked" left them out.
        $again = Appointment::create([
            'company_id' => $this->company->id, 'customer_id' => $this->customer->id, 'user_id' => User::factory()->create()->id,
            'status' => 'scheduled', 'scheduled_at' => now()->addWeek(), 'service_title' => 'Fence stain',
        ]);
        $this->assertSame('active', $this->customer->refresh()->lifecycle_stage->value);
        $this->actingAs($this->pro)->get('/portal/contractor/customers')->assertOk()->assertViewHas('stats', fn (array $stats): bool => ($stats['booked'] ?? null) === 1);

        $again->update(['status' => 'completed']);
        $this->assertSame('customer', $this->customer->refresh()->lifecycle_stage->value);
    }

    /**
     * "Job booked" never went back: a past customer whose new request was called off, or closed after
     * two quiet weeks, stayed "Job booked" with nothing booked, and counted in "With a job booked".
     */
    public function test_the_stage_goes_back_when_the_last_job_ahead_ends(): void
    {
        $job = fn (string $status, mixed $at): Appointment => Appointment::create([
            'company_id' => $this->company->id, 'customer_id' => $this->customer->id, 'user_id' => $this->pro->id,
            'status' => $status, 'scheduled_at' => $at, 'service_title' => 'Gate repair',
        ]);

        $request = $job('pending', null);
        $this->assertSame('active', $this->customer->refresh()->lifecycle_stage->value);
        $request->update(['status' => 'cancelled']);
        $this->assertSame('lead', $this->customer->refresh()->lifecycle_stage->value);

        $job('scheduled', now()->subWeek())->update(['status' => 'completed']);
        $first = $job('scheduled', now()->addDay());
        $second = $job('scheduled', now()->addWeek());
        // One of two finished: the other is still ahead.
        $first->update(['status' => 'completed']);
        $this->assertSame('active', $this->customer->refresh()->lifecycle_stage->value);
        $second->update(['status' => 'declined']);
        $this->assertSame('customer', $this->customer->refresh()->lifecycle_stage->value);

        // A stage the pro set is theirs: calling off a job does not move "Gone quiet".
        $third = $job('scheduled', now()->addDays(3));
        $this->customer->update(['lifecycle_stage' => 'dormant']);
        $third->update(['status' => 'cancelled']);
        $this->assertSame('dormant', $this->customer->refresh()->lifecycle_stage->value);

        // Passed to another business, the job leaves this book's record with nothing ahead.
        $this->customer->update(['lifecycle_stage' => 'customer']);
        $passed = $job('scheduled', now()->addDays(4));
        $this->assertSame('active', $this->customer->refresh()->lifecycle_stage->value);
        $elsewhere = Customer::create(['company_id' => Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Other Co', 'is_active' => true])->id, 'first_name' => 'Ann']);
        $passed->update(['customer_id' => $elsewhere->id, 'company_id' => $elsewhere->company_id]);
        $this->assertSame('customer', $this->customer->refresh()->lifecycle_stage->value);
        $this->assertSame('active', $elsewhere->refresh()->lifecycle_stage->value);
    }

    /** The records from before stages moved: brought to where their jobs are, a past customer with a job booked included. */
    public function test_the_migration_puts_each_record_where_its_jobs_are(): void
    {
        $book = fn (string $name, string $stage): Customer => Customer::create(['company_id' => $this->company->id, 'first_name' => $name, 'lifecycle_stage' => $stage]);
        $job = fn (Customer $customer, string $status) => Appointment::withoutEvents(fn (): Appointment => Appointment::create([
            'company_id' => $this->company->id, 'customer_id' => $customer->id, 'user_id' => $this->pro->id,
            'status' => $status, 'scheduled_at' => now()->addDay(), 'service_title' => 'Gate repair',
        ]));
        $done = $book('Ann', 'lead');
        $job($done, 'completed');
        $again = $book('Bea', 'lead');
        $job($again, 'completed');
        $job($again, 'scheduled');
        $past = $book('Cal', 'customer');
        $job($past, 'on_route');
        $quiet = $book('Dee', 'dormant');
        $job($quiet, 'scheduled');
        $nothing = $book('Eve', 'lead');
        // A job from April nobody closed is not a job booked.
        $stale = $book('Fay', 'customer');
        Appointment::withoutEvents(fn (): Appointment => Appointment::create([
            'company_id' => $this->company->id, 'customer_id' => $stale->id, 'user_id' => $this->pro->id,
            'status' => 'scheduled', 'scheduled_at' => now()->subMonths(5), 'service_title' => 'Gate repair',
        ]));

        $this->migrate('2026_09_26_000001_customer_stages_follow_their_jobs.php');

        $this->assertSame(
            ['customer', 'active', 'active', 'dormant', 'lead', 'customer'],
            array_map(fn (Customer $customer): string => $customer->refresh()->lifecycle_stage->value, [$done, $again, $past, $quiet, $nothing, $stale]),
        );
    }

    private function log(string $type, int $id, string $kind, string $summary, int $minutesAgo): void
    {
        ActivityEntry::create([
            'company_id' => $this->company->id, 'subject_type' => $type, 'subject_id' => $id,
            'actor_type' => ActivityActorType::System, 'kind' => $kind, 'summary' => $summary, 'occurred_at' => now()->subMinutes($minutesAgo),
        ]);
    }
}
