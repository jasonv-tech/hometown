<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Listing;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * The earnings page counted a job booked by Homie in the money but not in the
 * jobs (it has no listing), so the average per job came out high, and it put
 * an evening job on the next day, the day in UTC.
 */
final class TheEarningsPageCountsEveryJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_job_done_counts_once_on_its_own_day(): void
    {
        $this->travelTo(Date::parse('2026-09-25 12:00', Timezone::BUSINESS));
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $listing = Listing::create(['company_id' => $company->id, 'title' => 'Fence repair', 'price' => 300]);
        $job = fn (array $fields): Appointment => tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'completed', ...Typed::keyed($fields),
        ])->save());
        // 8 p.m. on the 23rd in Mississippi is already the 24th in UTC.
        $job(['service_title' => 'Gate repair', 'price' => 180, 'scheduled_at' => Date::parse('2026-09-23 20:00', Timezone::BUSINESS)->utc()]);
        $job(['listing_id' => $listing->id, 'price' => 300, 'scheduled_at' => Date::parse('2026-09-20 10:00', Timezone::BUSINESS)->utc()]);

        $page = $this->actingAs($pro)->getJson('/portal/contractor/earnings?period=7d')->assertOk();

        $page->assertJsonPath('totals.jobsCompleted', 2)
            ->assertJsonPath('totals.earned', 480)
            ->assertJsonPath('totals.avgPerJob', 240);
        $this->assertSame(['2026-09-20', '2026-09-23'], array_column($this->arr($page->json('series')), 'date'));
        $this->assertEqualsCanonicalizing(['Gate repair', 'Fence repair'], array_column($this->arr($page->json('byService')), 'title'));

        // Finished with no price yet: a job done, not $0 earned. The average stayed $240 on the home page
        // and fell to $160 here, and the service read "$0".
        $job(['service_title' => 'Deck wash', 'price' => null, 'scheduled_at' => Date::parse('2026-09-24 10:00', Timezone::BUSINESS)->utc()]);
        $page = $this->actingAs($pro)->getJson('/portal/contractor/earnings?period=7d')->assertOk();
        $page->assertJsonPath('totals.jobsCompleted', 3)
            ->assertJsonPath('totals.earned', 480)
            ->assertJsonPath('totals.avgPerJob', 240)
            ->assertJsonPath('totals.unpricedJobs', 1);
        $this->assertSame(['jobs' => 1, 'unpriced' => 1], array_intersect_key($this->arr(collect($this->arr($page->json('byService')))->firstWhere('title', 'Deck wash')), ['jobs' => 1, 'unpriced' => 1]));
    }
}
