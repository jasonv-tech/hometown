<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Services\App\AppointmentForOwnJob;
use App\Support\Typed;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The pro's Customers said "Everyone you have worked for" and "Work done $0",
 * while the home counted $1,130: the people who booked through Homie have an
 * account and no record in the pro's book, and the list left all of them out.
 */
final class EveryoneWhoBookedTheProIsACustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_people_who_booked_through_homie_are_listed_and_counted(): void
    {
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (array $fields): Appointment => tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $company->id, 'service_title' => 'Gate repair', ...Typed::keyed($fields),
        ])->save());

        // In the book: a customer who texted the line, with a job done.
        $jane = Customer::create(['company_id' => $company->id, 'first_name' => 'Jane', 'last_name' => 'Porter', 'phone_e164' => '+16015550147', 'source' => 'sms']);
        $job(['user_id' => $pro->id, 'customer_id' => $jane->id, 'status' => 'completed', 'price' => 200, 'scheduled_at' => now()->subDays(9)]);
        // Through Homie, a job done and one ahead; in one tap from the feed, a job that was cancelled.
        $mark = User::factory()->create(['first_name' => 'Mark', 'last_name' => 'Ellis', 'email' => 'mark@example.test', 'phone' => '+12285550188']);
        $job(['user_id' => $mark->id, 'created_by_ai' => true, 'ordered_at' => now()->subDays(10), 'status' => 'completed', 'price' => 350, 'scheduled_at' => now()->subDays(4)]);
        $next = $job(['user_id' => $mark->id, 'created_by_ai' => true, 'ordered_at' => now(), 'status' => 'scheduled', 'scheduled_at' => now()->addDays(3)]);
        $lucy = User::factory()->create(['first_name' => 'Lucy', 'last_name' => 'Tran', 'email' => 'lucy@example.test']);
        $job(['user_id' => $lucy->id, 'ordered_at' => now()->subDays(25), 'status' => 'cancelled', 'scheduled_at' => now()->subDays(20)]);
        // Jobs the pro put on their own calendar from the app: one filed under the account of a customer
        // who has an email, who is theirs as much as anyone who booked; one under the stand-in, nobody.
        $fromTheApp = fn (string $clientId, ?int $appCustomerId): ?Appointment => resolve(AppointmentForOwnJob::class)->ensureFor(AppJob::create([
            'user_id' => $pro->id, 'client_id' => $clientId, 'app_customer_id' => $appCustomerId, 'status' => 'scheduled',
            'service_title' => 'Deck repair', 'scheduled_at' => now()->addDays(6), 'updated_at_ms' => now()->valueOf(),
        ]), $pro);
        $this->assertInstanceOf(Appointment::class, $fromTheApp((string) Str::uuid(), AppCustomer::create(['user_id' => $pro->id, 'client_id' => (string) Str::uuid(), 'first_name' => 'Owen', 'email' => 'owen@example.test', 'updated_at_ms' => now()->valueOf()])->id));
        $this->assertInstanceOf(Appointment::class, $fromTheApp((string) Str::uuid(), null));
        // Someone the book already has by their account shows there, not twice, even for a job Homie booked.
        $linked = User::factory()->create(['first_name' => 'Ana']);
        Customer::create(['company_id' => $company->id, 'user_id' => $linked->id, 'first_name' => 'Ana', 'source' => 'manual']);
        $job(['user_id' => $linked->id, 'created_by_ai' => true, 'ordered_at' => now(), 'status' => 'scheduled', 'scheduled_at' => now()->addDays(5)]);

        $page = $this->actingAs($pro)->get('/portal/contractor/customers')->assertOk();

        $people = collect($this->arr($page->viewData('withAnAccount')))->keyBy('name');
        // Owen, as the pro saved him: not "Owen Client", a last name the app made up.
        $this->assertSame(['Owen', 'Mark Ellis', 'Lucy Tran'], $people->keys()->all());
        // Mark's row opens his next job and says when it is; Lucy's, her last one.
        $mark = $people['Mark Ellis'];
        $this->assertSame([2, 35000, $next->id, true, $next->scheduled_at?->toIso8601String()], [data_get($mark, 'jobs'), data_get($mark, 'work_done_cents'), data_get($mark, 'job_id'), data_get($mark, 'ahead'), data_get($mark, 'next_job_at')]);
        $this->assertSame([1, 0, false, null], [data_get($people, 'Lucy Tran.jobs'), data_get($people, 'Lucy Tran.work_done_cents'), data_get($people, 'Lucy Tran.ahead'), data_get($people, 'Lucy Tran.next_job_at')]);
        $this->assertNotNull(data_get($people, 'Lucy Tran.last_job_at'));
        // The totals count everyone: two in the book, three with an account; $200 and $350 of work.
        $this->assertSame(['total' => 5, 'work_done_cents' => 55000], array_intersect_key($this->arr($page->viewData('stats')), ['total' => 0, 'work_done_cents' => 0]));
        $this->assertSame(2, Typed::int(data_get($page->viewData('stats'), 'booked')) - Customer::where('company_id', $company->id)->where('lifecycle_stage', 'active')->count());

        // A search looks at them too, by name or by the phone's digits; a stage filter leaves them out.
        $this->assertSame(['Lucy Tran'], array_column($this->arr($this->actingAs($pro)->get('/portal/contractor/customers?search=lucy')->viewData('withAnAccount')), 'name'));
        $this->assertSame(['Mark Ellis'], array_column($this->arr($this->actingAs($pro)->get('/portal/contractor/customers?search=555-0188')->viewData('withAnAccount')), 'name'));
        $this->assertSame([], $this->actingAs($pro)->get('/portal/contractor/customers?lifecycle_stage=lead')->viewData('withAnAccount'));
    }

    /**
     * Customers' "Work done" counts the people on the page, whoever booked the job. What no one on it is credited with
     * (under the stand-in, under the pro, or a record another business's book has) is said under the total: with it,
     * every finished job with a price. More in docs/internal/audit/EveryoneWhoBookedTheProIsACustomerTest.md.
     */
    public function test_the_work_done_with_no_customer_on_file_is_said_under_the_total(): void
    {
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (array $fields): Appointment => tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $company->id, 'service_title' => 'Gate repair', 'scheduled_at' => now()->subDays(4), ...Typed::keyed($fields),
        ])->save());

        $jane = Customer::create(['company_id' => $company->id, 'first_name' => 'Jane', 'source' => 'sms']);
        $job(['user_id' => $pro->id, 'customer_id' => $jane->id, 'status' => 'completed', 'price' => 200]);
        $mark = User::factory()->create(['first_name' => 'Mark']);
        $job(['user_id' => $mark->id, 'created_by_ai' => true, 'ordered_at' => now()->subDays(10), 'status' => 'completed', 'price' => 350]);
        // From the app, done: under the stand-in, and under a customer's account the book does not have.
        $fromTheApp = function (string $clientId, ?int $appCustomerId, float $price) use ($pro): void {
            $appointment = resolve(AppointmentForOwnJob::class)->ensureFor(AppJob::create([
                'user_id' => $pro->id, 'client_id' => $clientId, 'app_customer_id' => $appCustomerId, 'status' => 'scheduled',
                'service_title' => 'Deck repair', 'scheduled_at' => now()->subDays(3), 'updated_at_ms' => now()->valueOf(),
            ]), $pro);
            $appointment?->forceFill(['status' => 'completed', 'price' => $price])->save();
        };
        $fromTheApp((string) Str::uuid(), null, 350);
        $fromTheApp((string) Str::uuid(), AppCustomer::create(['user_id' => $pro->id, 'client_id' => (string) Str::uuid(), 'first_name' => 'Owen', 'email' => 'owen@example.test', 'updated_at_ms' => now()->valueOf()])->id, 90);
        $quinnHere = $this->workOffTheBooks($company, $job, $pro);

        $page = $this->actingAs($pro)->get('/portal/contractor/customers')->assertOk();
        $stats = $page->viewData('stats');

        $this->assertSame(68000, data_get($stats, 'work_done_cents'));
        $this->assertSame([$quinnHere->id => 4000], Customer::workDoneCents([$quinnHere->id]));
        $this->assertSame(9000, data_get(collect($this->arr($page->viewData('withAnAccount')))->firstWhere('name', 'Owen'), 'work_done_cents'));
        $this->assertSame(['cents' => 61000, 'jobs' => 4], data_get($stats, 'work_not_on_file'));
        // Finished with no price yet: said as such, not as $0 of work (the pro's own job above, and Nina's).
        $nina = User::factory()->create(['first_name' => 'Nina', 'last_name' => 'Hale']);
        $job(['user_id' => $nina->id, 'created_by_ai' => true, 'status' => 'completed', 'price' => null]);
        $page = $this->actingAs($pro)->get('/portal/contractor/customers');
        $this->assertSame([0, 1], array_values(array_intersect_key($this->arr(collect($this->arr($page->viewData('withAnAccount')))->firstWhere('name', 'Nina Hale')), ['work_done_cents' => 0, 'unpriced' => 0])));
        $this->assertSame(2, data_get($page->viewData('stats'), 'unpriced_jobs'));
        // A record's own job closed without a price: its row says so, beside the work that has one.
        $job(['user_id' => $pro->id, 'customer_id' => $jane->id, 'status' => 'completed', 'price' => null]);
        $rows = collect($this->arr($this->actingAs($pro)->getJson('/portal/contractor/customers')->json('customers.data')))->keyBy('id');
        $this->assertSame([20000, 1], [data_get($rows->get($jane->id), 'work_done_cents'), data_get($rows->get($jane->id), 'unpriced')]);
        $this->assertSame(0, data_get($rows->get($quinnHere->id), 'unpriced'));
        $everything = (int) round((float) Appointment::where('company_id', $company->id)->where('status', 'completed')->where('price', '>', 0)->sum('price') * 100);
        $this->assertSame($everything, Typed::int(data_get($stats, 'work_done_cents')) + Typed::int(data_get($stats, 'work_not_on_file.cents')));
    }

    /**
     * Jobs done for people the list does not hold: a removed record, a call-off, no price, a deleted account, and a record at another business.
     *
     * @param  Closure(array<mixed>):Appointment  $job
     */
    private function workOffTheBooks(Company $company, Closure $job, User $pro): Customer
    {
        // A customer the pro removed from the book: their job's work is on file for nobody now.
        $removed = Customer::create(['company_id' => $company->id, 'first_name' => 'Carl', 'source' => 'manual']);
        $job(['user_id' => $pro->id, 'customer_id' => $removed->id, 'status' => 'completed', 'price' => 120]);
        $removed->delete();
        // Not work done: cancelled, or finished with no price yet.
        $job(['user_id' => $pro->id, 'status' => 'cancelled', 'price' => 500]);
        $job(['user_id' => $pro->id, 'status' => 'completed', 'price' => null]);
        // Booked by someone who then deleted their account: the work is on file for nobody.
        $pete = User::factory()->create(['first_name' => 'Pete']);
        $job(['user_id' => $pete->id, 'created_by_ai' => true, 'status' => 'completed', 'price' => 60]);
        $pete->delete();
        // Quinn deleted his account too, but the book keeps his record: the work is his record's, once.
        $quinn = User::factory()->create(['first_name' => 'Quinn']);
        $quinnHere = Customer::create(['company_id' => $company->id, 'user_id' => $quinn->id, 'first_name' => 'Quinn', 'source' => 'manual']);
        $job(['user_id' => $quinn->id, 'created_by_ai' => true, 'status' => 'completed', 'price' => 40]);
        $quinn->delete();
        // Filed under another business's record of Ruth, who is in this book too: counted once, as not on file.
        $ruth = User::factory()->create(['first_name' => 'Ruth']);
        Customer::create(['company_id' => $company->id, 'user_id' => $ruth->id, 'first_name' => 'Ruth', 'source' => 'manual']);
        $other = Company::create(['owner_id' => User::factory()->create(['is_contractor' => true])->id, 'name' => 'Gulf Coast Gates', 'is_active' => true]);
        $elsewhere = Customer::create(['company_id' => $other->id, 'user_id' => $ruth->id, 'first_name' => 'Ruth', 'source' => 'manual']);
        $job(['user_id' => $ruth->id, 'customer_id' => $elsewhere->id, 'status' => 'completed', 'price' => 80]);

        return $quinnHere;
    }
}
