<?php

declare(strict_types=1);

namespace Tests\Feature\Ops;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Support\Typed;
use Database\Seeders\FullDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * The demo seeder looked its account up and stopped when it wasn't there, which on a fresh database it never is. It
 * makes the account now, and it runs only on a developer's database: anywhere else it would delete a business's data
 * first, and leave an account that signs in with "password".
 */
final class TheDemoDataSeedsAFreshDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fresh_database_gets_the_demo_business(): void
    {
        $this->seed(FullDemoSeeder::class);

        $demo = User::where('email', 'demo@wfskills.local')->sole();
        $this->assertTrue((bool) $demo->is_contractor);
        $company = Company::where('owner_id', $demo->id)->sole();
        $this->assertGreaterThan(0, Appointment::where('company_id', $company->id)->count());
    }

    /** Run again, it stopped on the unique email of a customer its own cleanup had only soft-deleted. */
    public function test_it_runs_again_over_its_own_data(): void
    {
        $this->seed(FullDemoSeeder::class);
        $this->seed(FullDemoSeeder::class);

        $company = Company::where('owner_id', User::where('email', 'demo@wfskills.local')->sole()->id)->sole();
        $this->assertSame(0, Customer::onlyTrashed()->where('company_id', $company->id)->count());
        $this->assertGreaterThan(0, Customer::where('company_id', $company->id)->count());
    }

    /**
     * The picture of the customers on the home page came from this data, and said
     * "Not booked yet" beside $1,550 of work done: stages were picked at random.
     */
    public function test_each_customer_stands_where_their_jobs_are(): void
    {
        $this->seed(FullDemoSeeder::class);

        $company = Company::where('owner_id', User::where('email', 'demo@wfskills.local')->sole()->id)->sole();
        $customers = Customer::where('company_id', $company->id)->get();
        $this->assertGreaterThan(0, $customers->count());

        foreach ($customers as $customer) {
            $jobs = Appointment::where('customer_id', $customer->id)->pluck('status');
            $stage = $customer->lifecycle_stage->value;
            if ($jobs->contains(fn (string $status): bool => in_array($status, [...Appointment::BOOKED, ...Appointment::UNDER_WAY], true))) {
                $this->assertSame('active', $stage, "customer {$customer->id} has a job ahead");
            } elseif ($jobs->contains('completed')) {
                $this->assertContains($stage, ['customer', 'dormant'], "customer {$customer->id} has work done");
            } else {
                $this->assertContains($stage, ['lead', 'churned'], "customer {$customer->id} has no job");
                $this->assertNull($customer->last_job_at);
            }
        }
    }

    public function test_every_job_is_on_the_quarter_hour(): void
    {
        $this->seed(FullDemoSeeder::class);

        $company = Company::where('owner_id', User::where('email', 'demo@wfskills.local')->sole()->id)->sole();
        $times = Appointment::where('company_id', $company->id)->whereNotNull('scheduled_at')->pluck('scheduled_at');
        $this->assertGreaterThan(0, $times->count());
        // The home page's pictures show these times: "2:21 PM" is not a time anyone books.
        $this->assertSame([], $times->map(fn (mixed $at): Carbon => Date::parse(Typed::stringOrNull($at)))->reject(fn (Carbon $at): bool => $at->minute % 15 === 0 && $at->second === 0)->map(fn (Carbon $at): string => $at->toTimeString())->values()->all());
    }

    public function test_it_never_runs_on_production_or_staging(): void
    {
        foreach (['production', 'staging'] as $environment) {
            $this->app->detectEnvironment(fn (): string => $environment);

            $this->command('db:seed', ['--class' => FullDemoSeeder::class, '--force' => true])
                ->expectsOutputToContain('The demo data is for local databases only.');

            $this->assertSame(0, User::where('email', 'demo@wfskills.local')->count(), $environment);
        }
    }
}
