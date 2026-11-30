<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Actions\Reports\CountJobsByStatusAction;
use App\Actions\Reports\ReadConversionFunnelAction;
use App\Actions\Reports\ReadRatingTrendAction;
use App\Actions\Reports\ReadRevenueSeriesAction;
use App\Actions\Reports\ReadTopServicesAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\TestCase;

/**
 * Reports said "5 jobs, all scheduled" of the five jobs the calendar lists to
 * close; its service lists left out every job Homie booked (they have no
 * listing); and a review left in the evening landed on the next day.
 */
final class TheProsReportsSayWhereTheJobsStandTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 21:00', Timezone::BUSINESS));
        $this->company = Company::create(['owner_id' => User::factory()->create(['is_contractor' => true])->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
    }

    public function test_a_confirmed_job_whose_hour_passed_is_one_to_close(): void
    {
        $this->job('scheduled', '2026-09-24 10:00');
        $this->job('scheduled', '2026-09-28 08:00');
        $this->job('scheduled', '2026-09-28 22:30');
        $this->job('scheduled', '2026-10-02 10:00');

        $counts = resolve(CountJobsByStatusAction::class)->execute($this->company->id, now()->subDays(30), now()->addDays(30));

        // At 9 PM, this morning's job is one to close, as on the home and Jobs; tonight's is still ahead.
        $this->assertSame(['past_due' => 2, 'scheduled' => 2], collect($counts)->sortKeys()->all());
        $this->assertSame(4, resolve(ReadConversionFunnelAction::class)->execute($this->company->id, now()->subDays(30), now()->addDays(30))['scheduled']);
    }

    /** The five came by number of jobs and were listed by work done: a $2,400 deck fell out behind three $120 faucets. */
    public function test_the_five_services_are_the_ones_with_the_most_work_done(): void
    {
        foreach (['Faucet repair' => [120, 120, 120], 'Toilet repair' => [110, 110], 'Door lock change' => [90, 90], 'Light fixture' => [100, 100], 'Drywall patch' => [150, 150], 'Deck staining' => [2400]] as $title => $prices) {
            foreach ($prices as $price) {
                $this->job('completed', '2026-09-25 10:00', ['service_title' => $title, 'price' => $price]);
            }
        }

        $top = resolve(ReadTopServicesAction::class)->execute($this->company->id, now()->subDays(30), now()->addDay(), 5);

        $this->assertSame(['Deck staining', 'Faucet repair', 'Drywall patch', 'Toilet repair', 'Light fixture'], array_column($top, 'title'));
    }

    /** The chart drew a line from Sep 14 to Sep 16 over the 15th, when nothing was done: every day is there, at zero if so. */
    public function test_the_work_done_counts_every_day_of_the_period(): void
    {
        $this->job('completed', '2026-09-25 10:00');
        $this->job('completed', '2026-09-27 10:00', ['price' => 0]);

        $days = collect(resolve(ReadRevenueSeriesAction::class)->execute($this->company->id, Date::parse('2026-09-24 00:00', Timezone::BUSINESS), now()))->keyBy('date');

        $this->assertSame(['2026-09-24', '2026-09-25', '2026-09-26', '2026-09-27', '2026-09-28'], $days->keys()->all());
        $this->assertSame([0.0, 0], [data_get($days, '2026-09-26.total'), data_get($days, '2026-09-26.jobs')]);
        $this->assertSame([180.0, 1], [data_get($days, '2026-09-25.total'), data_get($days, '2026-09-25.jobs')]);
        // A job done with no price is a job, at $0, counted as one with no price: the page says so.
        $this->assertSame([0.0, 1, 1], [data_get($days, '2026-09-27.total'), data_get($days, '2026-09-27.jobs'), data_get($days, '2026-09-27.unpriced')]);
        $this->assertSame(0, data_get($days, '2026-09-25.unpriced'));

        // A deleted job is gone from every figure: the raw queries counted it.
        $this->job('completed', '2026-09-26 10:00', ['service_title' => 'Deck staining', 'price' => 900])->delete();
        $from = Date::parse('2026-09-24 00:00', Timezone::BUSINESS);
        $this->assertEqualsWithDelta(0.0, data_get(collect(resolve(ReadRevenueSeriesAction::class)->execute($this->company->id, $from, now()))->firstWhere('date', '2026-09-26'), 'total'), PHP_FLOAT_EPSILON);
        $this->assertSame(['completed' => 2], resolve(CountJobsByStatusAction::class)->execute($this->company->id, $from, now()));
        $this->assertSame(['Gate repair'], array_column(resolve(ReadTopServicesAction::class)->execute($this->company->id, $from, now()), 'title'));
    }

    public function test_the_services_count_homies_jobs_and_the_days_are_where_the_business_is(): void
    {
        $listing = Listing::create(['company_id' => $this->company->id, 'title' => 'Fence repair', 'price' => 200]);
        $this->job('completed', '2026-09-20 10:00', ['listing_id' => $listing->id, 'service_title' => null]);
        $this->job('completed', '2026-09-21 10:00');

        $services = collect(resolve(ReadTopServicesAction::class)->execute($this->company->id, now()->subDays(30), now()))->pluck('count', 'title')->sortKeys()->all();
        $this->assertSame(['Fence repair' => 1, 'Gate repair' => 1], $services);

        Review::rateCompany($this->company->id, User::factory()->create()->id, 5, 'Great work.');
        $this->assertSame('2026-09-28', data_get(resolve(ReadRatingTrendAction::class)->execute($this->company->id, now()->subDays(30), now()->addDay()), '0.date'));
    }

    /** @param  array<string, mixed>  $fields */
    private function job(string $status, string $at, array $fields = []): Appointment
    {
        return tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => $status,
            'service_title' => 'Gate repair', 'price' => 180, 'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), ...Typed::keyed($fields),
        ])->save());
    }
}
