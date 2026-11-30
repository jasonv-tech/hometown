<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\AppointmentHistory;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\ProviderAvailability;
use App\Models\Review;
use App\Models\User;
use App\Services\Crm\AssistantTools\GetSalesMetrics;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * The dashboard counted "5 active jobs" and listed none: the count took every
 * appointment left "scheduled", the list only future ones. The daily brief
 * looked for statuses no appointment has and showed nothing.
 */
final class TheContractorsDashboardAgreesWithItselfTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Date::parse('2026-09-25 11:00', Timezone::BUSINESS));
        $this->pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
            'is_contractor' => true, 'active_profile' => 'contractor',
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $this->pro->onboardingProgress()->forceCreate(['user_id' => $this->pro->id, 'profile_type' => 'contractor', 'is_completed' => true]);
        $company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->company = $company;
        foreach ([['2026-09-16 14:00', 'scheduled'], ['2026-09-26 09:00', 'scheduled'], ['2026-09-25 08:00', 'in_progress']] as [$at, $status]) {
            Appointment::create([
                'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => $status,
                'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => "{$status} {$at}",
            ]);
        }
    }

    public function test_the_count_and_the_list_are_the_same_jobs(): void
    {
        $response = $this->actingAs($this->pro)->get('/portal/contractor')->assertOk();

        $this->assertSame(2, data_get($response->viewData('stats'), 'activeProjects'));
        $this->assertCount(2, $this->arr($response->viewData('upcomingAppointments')));
    }

    /**
     * "Next 5 days" said "Open" on the pro's Saturday off, as if Homie would book it, and
     * offered "Set your working hours" to a pro who had set them.
     */
    public function test_the_days_ahead_say_which_are_days_off(): void
    {
        $weekAhead = fn () => $this->actingAs($this->pro)->get('/portal/contractor')->assertOk()->viewData('weekAhead');

        // Nothing set: the weekday default Homie books by, Friday the 25th through Tuesday.
        $this->assertSame([true, false, false, true, true], array_column($this->arr(data_get($weekAhead(), 'days')), 'working'));
        $this->assertFalse(data_get($weekAhead(), 'hours_set'));

        ProviderAvailability::ensureGlobal($this->company->id)->forceFill(['work_days' => [1, 2, 3, 4, 5, 6], 'slots' => [['start' => '07:00', 'end' => '15:00']]])->save();
        $this->assertSame(
            [['date' => '2026-09-25', 'working' => true], ['date' => '2026-09-26', 'working' => true], ['date' => '2026-09-27', 'working' => false]],
            array_slice($this->arr(data_get($weekAhead(), 'days')), 0, 3),
        );
        $this->assertTrue(data_get($weekAhead(), 'hours_set'));
    }

    public function test_the_end_of_day_counts_the_business_day_and_tomorrows_jobs(): void
    {
        // A job closed this morning; the setUp has one scheduled for 9:00 tomorrow.
        Appointment::where('status', 'in_progress')->sole()->update(['status' => 'completed', 'price' => 180]);
        // One finished last week and edited today still counts on the day it was finished.
        $old = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'in_progress',
            'scheduled_at' => now()->subWeek(), 'service_title' => 'Deck stain',
        ]);
        $this->travel(-6)->days();
        $old->update(['status' => 'completed']);
        $this->travelBack();
        $this->travelTo(Date::parse('2026-09-25 11:00', Timezone::BUSINESS));
        $old->update(['price' => 90]);

        $response = $this->actingAs($this->pro)->get('/portal/contractor/end-of-day')->assertOk();

        $this->assertSame(1, data_get($response->viewData('summary'), 'closed'));
        $this->assertEqualsWithDelta(180.0, data_get($response->viewData('summary'), 'earned'), PHP_FLOAT_EPSILON);
        $this->assertSame(['9:00 AM'], $this->viewed($response, 'tomorrowJobs')->pluck('time')->all());

        // A job from two days ago closed today with no price yet: done today, not a $0 earned, and
        // not a count "of" today's schedule, which read "2 of 1".
        $late = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'scheduled_at' => now()->subDays(2), 'service_title' => 'Gate repair',
        ]);
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$late->id}/status", ['status' => 'completed'])->assertOk();
        $summary = $this->actingAs($this->pro)->get('/portal/contractor/end-of-day')->viewData('summary');
        $this->assertSame([2, 180.0, 1], [data_get($summary, 'closed'), data_get($summary, 'earned'), data_get($summary, 'unpriced')]);
        $this->assertArrayNotHasKey('scheduled', $this->arr($summary));
        $this->assertNull(data_get($this->viewed($this->actingAs($this->pro)->get('/portal/contractor/end-of-day'), 'closedJobs')->firstWhere('title', 'Gate repair'), 'price'));
    }

    /** The brief's page reads scheduled, in_progress, completed_today and avg_rating; it was sent other keys and showed zeros. */
    public function test_the_daily_brief_sees_them_too(): void
    {
        $response = $this->actingAs($this->pro)->get('/portal/contractor/daily-briefing')->assertOk();

        $this->assertSame(['scheduled' => 1, 'in_progress' => 1, 'completed_today' => 0, 'avg_rating' => null], $response->viewData('stats'));
        $this->assertSame(
            ['In_progress 2026-09-25 08:00', 'Scheduled 2026-09-26 09:00'],
            $this->viewed($response, 'upcomingAppointments')->pluck('title')->all(),
        );
    }

    /** At 9 p.m. in Mississippi the day in UTC is already tomorrow; the pages still count the business day. */
    public function test_in_the_evening_the_pages_still_count_the_business_day(): void
    {
        $this->travelTo(Date::parse('2026-09-25 21:00', Timezone::BUSINESS));

        $stats = $this->actingAs($this->pro)->get('/portal/contractor')->assertOk()->viewData('stats');
        $this->assertSame([2, 1], [data_get($stats, 'activeProjects'), data_get($stats, 'pastDue')]);
        $this->assertSame(['9:00 AM'], $this->viewed($this->actingAs($this->pro)->get('/portal/contractor/end-of-day'), 'tomorrowJobs')->pluck('time')->all());
        $this->assertSame(
            ['scheduled' => 1, 'in_progress' => 1, 'completed_today' => 0, 'avg_rating' => null],
            $this->actingAs($this->pro)->get('/portal/contractor/daily-briefing')->viewData('stats'),
        );
        // Homie names the business day too, not tomorrow's date in UTC.
        $today = (new GetSalesMetrics)($this->company->id, ['period' => 'today']);
        $this->assertSame(['2026-09-25', '2026-09-25'], [data_get($today, 'period_start'), data_get($today, 'period_end')]);
    }

    /**
     * A job closed at 8:00 left today: the home's "Today" and the brief's "Jobs today" said 1 beside a
     * calendar, an End of day and a panel that said 2.
     */
    public function test_today_is_the_whole_day_done_jobs_too(): void
    {
        Appointment::create([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'completed', 'price' => 120,
            'scheduled_at' => Date::parse('2026-09-25 07:00', Timezone::BUSINESS)->utc(), 'service_title' => 'Gate latch',
        ]);
        Appointment::create([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'cancelled',
            'scheduled_at' => Date::parse('2026-09-25 15:00', Timezone::BUSINESS)->utc(), 'service_title' => 'Called off',
        ]);

        $home = $this->actingAs($this->pro)->get('/portal/contractor')->assertOk()->viewData('stats');
        $this->assertSame([2, 1], [data_get($home, 'todayAll'), data_get($home, 'todayJobs')]);
        $this->assertSame(2, data_get($this->actingAs($this->pro)->get('/portal/contractor/daily-briefing')->viewData('stats'), 'scheduled'));
    }

    /** "All jobs" started from the furthest date: jobs called off at the top, the ones to close off the first page. */
    public function test_jobs_list_what_needs_the_pro_first(): void
    {
        // Today's to close before the older one, as the home lists them: the home's link led to the oldest.
        foreach ([['2026-10-10 09:00', 'cancelled'], ['2026-09-20 10:00', 'completed'], ['2026-09-25 09:00', 'scheduled']] as [$at, $status]) {
            Appointment::create([
                'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => $status,
                'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => "{$status} {$at}",
            ]);
        }

        $titles = array_column($this->arr($this->actingAs($this->pro)->getJson('/portal/contractor/projects')->assertOk()->json('projects')), 'title');

        $this->assertSame([
            'Scheduled 2026-09-25 09:00',
            'Scheduled 2026-09-16 14:00',
            'In_progress 2026-09-25 08:00',
            'Scheduled 2026-09-26 09:00',
            'Cancelled 2026-10-10 09:00',
            'Completed 2026-09-20 10:00',
        ], $titles);
    }

    /** A job whose day passed while still "scheduled" is neither ahead nor gone: it is waiting to be closed. */
    public function test_a_past_job_left_open_is_counted_as_one_to_close(): void
    {
        $response = $this->actingAs($this->pro)->get('/portal/contractor')->assertOk();

        $this->assertSame(1, data_get($response->viewData('stats'), 'pastDue'));
        $this->assertSame(['Scheduled 2026-09-16 14:00'], array_column($this->arr($response->viewData('pastDueAppointments')), 'title'));
    }

    /** The earnings and reviews blocks read keys the page never sent, so they always said $0 and "No reviews yet". */
    public function test_the_money_and_the_reviews_reach_the_dashboard(): void
    {
        Appointment::where('status', 'in_progress')->update(['status' => 'completed', 'price' => 180]);
        Payment::create(['company_id' => $this->company->id, 'provider' => 'stripe', 'amount_cents' => 10000, 'currency' => 'usd', 'status' => 'succeeded', 'payment_type' => 'final', 'processed_at' => now()]);
        Review::rateCompany($this->company->id, User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez'])->id, 5, 'On time and tidy.');

        $response = $this->actingAs($this->pro)->get('/portal/contractor')->assertOk();
        $stats = $response->viewData('stats');

        $this->assertSame(18000, data_get($stats, 'totalEarnings'));
        $this->assertSame(18000, data_get($stats, 'avgJobValue'));
        $this->assertSame(10000, data_get($stats, 'collectedMtd'));
        // Homie counts the same way, and names each figure: $180 of work done, $100 collected, and a
        // job finished with no price yet that neither the work done nor the average takes in.
        Appointment::create(['company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'completed', 'scheduled_at' => now()->subDay(), 'service_title' => 'Fence repair']);
        $homie = (new GetSalesMetrics)($this->company->id, ['period' => 'this_month']);
        $this->assertSame([18000, 10000, 2, 1, '$180'], [data_get($homie, 'work_done_cents'), data_get($homie, 'collected_cents'), data_get($homie, 'completed_jobs'), data_get($homie, 'unpriced_jobs'), data_get($homie, 'avg_job_value')]);
        $this->assertArrayNotHasKey('revenue', $homie);
        $this->assertEqualsWithDelta(5.0, data_get($stats, 'averageRating'), PHP_FLOAT_EPSILON);
        $this->assertSame(1, data_get($stats, 'totalReviews'));
        $this->assertSame(['first_name' => 'Maria', 'last_name' => 'L'], data_get($response->viewData('recentReviews'), '0.user'));
    }

    /**
     * A job the pro scheduled from the app carries only an estimate. Finished, it showed "$299-$449" on Jobs and $0 of
     * work done on the home page, in Reports and in the panel, and it pulled the average down to $0.
     */
    public function test_a_job_finished_with_only_an_estimate_takes_its_price_when_it_is_done(): void
    {
        Mail::fake();
        $estimate = fn (string $title): Appointment => Appointment::create([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'in_progress',
            'service_title' => $title, 'price_min' => 299, 'price_max' => 449,
            'scheduled_at' => Date::parse('2026-09-25 08:30', Timezone::BUSINESS)->utc(),
        ]);
        $fans = $estimate('Ceiling fan installation');
        $gate = $estimate('Gate repair');
        // A job Homie booked without a price is stored at 0 (AiActionExecutor): no price either.
        $drain = $estimate('Drain cleaning');
        $drain->update(['price' => 0, 'price_min' => 0, 'price_max' => 0]);

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$fans->id}/status", ['status' => 'completed', 'price' => 350])
            ->assertOk()->assertJsonPath('appointment.price', 350)->assertJsonPath('appointment.price_min', null)
            // The page shows the close in its history at once, in the badges' words.
            ->assertJsonPath('appointment.histories.0.note', 'In progress → Completed');
        // A note written before reads the same way.
        AppointmentHistory::create(['appointment_id' => $fans->id, 'status' => 'completed', 'note' => 'Status changed from scheduled to completed']);
        $this->assertSame('Scheduled → Completed', data_get(data_get($this->actingAs($this->pro)->get("/portal/contractor/projects/{$fans->id}")->viewData('project'), 'histories'), '1.note'));
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$gate->id}/status", ['status' => 'completed'])->assertOk();
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$drain->id}/status", ['status' => 'completed'])->assertOk();

        // The customer's email gives what they were charged, with no note that it is an estimate.
        Mail::assertQueued(AppointmentNotificationMail::class, function (AppointmentNotificationMail $mail) use ($fans): bool {
            if ($mail->type !== 'work_complete' || $mail->appointment->id !== $fans->id) {
                return false;
            }

            $html = $mail->render();

            return str_contains($html, '$350') && ! str_contains($html, 'Parts and materials are extra');
        });

        $stats = $this->actingAs($this->pro)->get('/portal/contractor')->viewData('stats');
        $this->assertSame([35000, 35000, 2], [data_get($stats, 'totalEarnings'), data_get($stats, 'avgJobValue'), data_get($stats, 'unpricedJobs')]);
        // Homie answers the pro with the same numbers: the average is of the job that has a price.
        $homie = (new GetSalesMetrics)($this->company->id, ['period' => 'this_month']);
        $this->assertSame([3, '$350'], [data_get($homie, 'completed_jobs'), data_get($homie, 'avg_job_value')]);

        // The one left without a price takes it on its page, and only a finished job does.
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$gate->id}/price", ['price' => 210])
            ->assertOk()->assertJsonPath('appointment.price', 210);
        $open = Appointment::where('status', 'scheduled')->first();
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$open?->id}/price", ['price' => 100])->assertStatus(422);

        $stats = $this->actingAs($this->pro)->get('/portal/contractor')->viewData('stats');
        $this->assertSame([56000, 28000, 1], [data_get($stats, 'totalEarnings'), data_get($stats, 'avgJobValue'), data_get($stats, 'unpricedJobs')]);
        $homie = (new GetSalesMetrics)($this->company->id, ['period' => 'this_month']);
        $this->assertSame([3, '$280'], [data_get($homie, 'completed_jobs'), data_get($homie, 'avg_job_value')]);
    }

    /**
     * Homie books at the low end of its estimate so a job has a figure while it is ahead. Closed
     * without what the pro charged, that $317 counted as work done, the average and Reports took
     * it, and the page never asked for the real price.
     */
    public function test_a_job_homie_booked_at_its_estimate_has_no_price_until_the_pro_gives_it(): void
    {
        $homie = fn (array $price): Appointment => tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'in_progress', 'created_by_ai' => true,
            'service_title' => 'Deck staining', 'scheduled_at' => Date::parse('2026-09-25 08:30', Timezone::BUSINESS)->utc(), ...Typed::keyed($price),
        ])->save());
        $range = $homie(['price' => 317, 'price_min' => 317, 'price_max' => 475, 'price_range' => '$317-$475']);
        // A fixed quote is a price: the customer agreed to $160.
        $fixed = $homie(['price' => 160, 'price_min' => 160, 'price_max' => 160]);

        foreach ([$range, $fixed] as $job) {
            $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/status", ['status' => 'completed'])->assertOk();
        }

        $this->assertSame([null, 317.0, 475.0], [$range->refresh()->price, (float) $range->refresh()->price_min, (float) $range->refresh()->price_max]);
        $this->assertEquals(160, $fixed->refresh()->price);
        $stats = $this->actingAs($this->pro)->get('/portal/contractor')->viewData('stats');
        $this->assertSame([16000, 1], [data_get($stats, 'totalEarnings'), data_get($stats, 'unpricedJobs')]);
        // Its page asks for the price, and the answer is the job's one figure.
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$range->id}/price", ['price' => 450])
            ->assertOk()->assertJsonPath('appointment.price', 450)->assertJsonPath('appointment.price_min', null);
    }

    /** At 1 PM the home read "Next: Mon 11:00 AM" for a job two hours gone that nobody had closed. */
    public function test_a_job_from_earlier_today_is_to_close_not_next(): void
    {
        $lastWeek = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'service_title' => 'Fence repair', 'scheduled_at' => Date::parse('2026-09-18 09:00', Timezone::BUSINESS)->utc(),
        ]);
        $earlier = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'scheduled_at' => Date::parse('2026-09-25 09:30', Timezone::BUSINESS)->utc(),
        ]);
        $page = $this->actingAs($this->pro)->get('/portal/contractor');

        // At 11:00, the 9:30 job nobody closed is not ahead: it is to close, with its day named as today.
        $upcoming = collect($this->arr($page->viewData('upcomingAppointments')));
        $this->assertNotContains($earlier->id, $upcoming->pluck('id')->all());
        $toClose = collect($this->arr($page->viewData('pastDueAppointments')))->keyBy('id');
        $this->assertTrue(data_get($toClose->get($earlier->id), 'earlier_today'));
        // Today's first: it is the one the pro can still reach or move. Then the oldest.
        $this->assertSame($earlier->id, $toClose->keys()->first());
        $older = $toClose->except([$earlier->id])->pluck('scheduled_at')->values()->all();
        $this->assertContains($lastWeek->id, $toClose->keys()->all());
        $this->assertSame(collect($older)->sort()->values()->all(), $older);
        $stats = $page->viewData('stats');
        $this->assertSame($toClose->count(), data_get($stats, 'pastDue'));
        $this->assertSame($upcoming->count(), data_get($stats, 'activeProjects'));
        // Still on today's schedule, as the daily brief and Homie count it.
        $this->assertSame(Appointment::where('company_id', $this->company->id)->scheduledToday()->count(), data_get($stats, 'todayJobs'));
        $this->assertContains($earlier->id, Appointment::where('company_id', $this->company->id)->scheduledToday()->pluck('id')->all());
        // And of today's, the one waiting to be closed, which the greeting names.
        $this->assertSame(1, data_get($stats, 'todayToClose'));
    }

    /** "New leads 3, waiting for your answer" opened a Leads page with one New: the tile counted deals. */
    public function test_new_leads_are_the_leads_the_leads_page_lists_as_new(): void
    {
        Lead::create(['company_id' => $this->company->id, 'first_name' => 'Amanda', 'service_type' => 'Carpentry', 'status' => 'new']);
        Lead::create(['company_id' => $this->company->id, 'first_name' => 'Ben', 'service_type' => 'Fencing', 'status' => 'qualifying']);
        $customer = Customer::create(['company_id' => $this->company->id, 'first_name' => 'Carla', 'source' => 'manual']);
        foreach (['Deck quote', 'Fence quote', 'Gate quote'] as $title) {
            Deal::create(['company_id' => $this->company->id, 'customer_id' => $customer->id, 'title' => $title, 'stage' => 'new']);
        }

        $crm = $this->actingAs($this->pro)->get('/portal/contractor')->viewData('crmData');
        $this->assertSame(1, data_get($crm, 'new_leads'));
        $this->assertSame(1, $this->actingAs($this->pro)->getJson('/portal/contractor/leads')->json('stats.new'));
    }

    /** The booking link pointed at /c/{id}, a page that never existed. */
    public function test_the_booking_link_is_the_live_public_page_or_nothing(): void
    {
        $this->assertNull($this->actingAs($this->pro)->get('/portal/contractor')->viewData('bookingUrl'));

        $this->company->forceFill(['public_slug' => 'whitfield-fence'])->save();
        $url = $this->actingAs($this->pro)->get('/portal/contractor')->assertOk()->viewData('bookingUrl');

        $this->assertSame(url('/b/whitfield-fence'), $url);
        $this->get($url)->assertOk();
    }

    /** From the Jobs page a cancel was a bare column update: the customer never heard. */
    public function test_a_job_cancelled_from_the_jobs_page_tells_the_customer(): void
    {
        Mail::fake();
        $job = Appointment::where('scheduled_at', '>', now())->where('status', 'scheduled')->sole();
        $job->user?->forceFill(['email_notifications' => true])->save();

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/status", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('appointment.status', 'cancelled');

        Mail::assertQueued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail): bool => $mail->type === 'cancelled' && $mail->user->is($job->user));
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/status", ['status' => 'on_route'])->assertStatus(422);
    }
}
