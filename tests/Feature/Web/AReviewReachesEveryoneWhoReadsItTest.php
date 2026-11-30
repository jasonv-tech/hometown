<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\TestCase;

/**
 * Customers rate the business. The pro's reviews page, the setup steps and the reports looked for appointment reviews
 * nobody writes, so they stayed empty; the public booking profile asked for columns the table does not have and
 * answered 500 once a pro chose an address for it.
 */
final class AReviewReachesEveryoneWhoReadsItTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $customer;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
            'is_contractor' => true, 'active_profile' => 'contractor',
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $this->pro->onboardingProgress()->forceCreate(['user_id' => $this->pro->id, 'profile_type' => 'contractor', 'is_completed' => true]);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->company->forceFill(['public_slug' => 'whitfield-fence'])->save();
        $this->customer = User::create([
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    public function test_a_rating_from_the_portal_shows_on_the_pros_page_and_the_booking_profile(): void
    {
        $appointment = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $this->customer->id, 'status' => 'completed',
            'scheduled_at' => now()->subDay(), 'service_title' => 'Fence repair',
        ]);

        $this->actingAs($this->customer)->postJson("/portal/client/appointments/{$appointment->id}/rate", ['stars' => 5, 'comment' => 'On time and tidy.'])->assertOk();

        $this->assertSame('company', Review::sole()->reviewable_type);
        $mine = $this->actingAs($this->pro)->getJson('/portal/contractor/reviews')->assertOk();
        $this->assertSame(1, $mine->json('aggregate.count'));

        $this->app['auth']->forgetGuards();
        $profile = $this->get('/b/whitfield-fence')->assertOk();
        $this->assertSame(1, data_get($profile->viewData('company'), 'review_count'));
        $this->assertSame('Maria L', data_get($this->viewed($profile, 'reviews')->first(), 'reviewer_name'));
    }

    /** The reviews page wrote rated_at through update(), which drops a field that is not fillable. */
    public function test_a_rating_from_the_reviews_page_keeps_its_date_and_reaches_the_business(): void
    {
        $appointment = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $this->customer->id, 'status' => 'completed',
            'scheduled_at' => now()->subDay(), 'service_title' => 'Gate repair',
        ]);

        $this->actingAs($this->customer)->postJson('/portal/client/reviews', ['appointment_id' => $appointment->id, 'stars' => 4, 'comment' => 'Good work.'])->assertOk();

        $this->assertNotNull($appointment->refresh()->rated_at);
        $this->assertSame(4, Typed::int(Review::query()->ofCompany($this->company->id)->value('stars')));
    }

    /** It filtered listings on is_active, a column they do not have: MariaDB answered 500. */
    public function test_the_booking_profile_lists_the_pros_services(): void
    {
        Listing::create(['company_id' => $this->company->id, 'title' => 'Fence repair', 'description' => 'Posts, rails and pickets.', 'price' => 180]);

        $listings = $this->viewed($this->get('/b/whitfield-fence')->assertOk(), 'listings');

        $this->assertSame(['Fence repair'], $listings->pluck('title')->all());
        $this->assertSame(18000, data_get($listings->first(), 'price_cents'));
    }

    public function test_rows_written_with_the_class_name_still_count(): void
    {
        Review::create(['reviewable_type' => Company::class, 'reviewable_id' => $this->company->id, 'user_id' => $this->customer->id, 'stars' => 4]);
        Review::rateCompany($this->company->id, $this->customer->id, 2, 'A second try');

        $this->assertSame(1, Review::query()->ofCompany($this->company->id)->count(), 'a second rating keeps the first');
        $this->assertEqualsWithDelta(4.0, data_get($this->get('/b/whitfield-fence')->assertOk()->viewData('company'), 'average_rating'), PHP_FLOAT_EPSILON);
    }

    /** "Request a review" posted to a page that only answers GET: it failed every time. */
    public function test_a_pro_asks_the_customer_of_a_finished_job_once_every_few_days(): void
    {
        Mail::fake();
        $this->customer->forceFill(['email_notifications' => true])->save();
        $job = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $this->customer->id, 'status' => 'completed',
            'scheduled_at' => now()->subDay(), 'service_title' => 'Fence repair',
        ]);

        $this->actingAs($this->pro)->getJson('/portal/contractor/api/reviews/requestable')
            ->assertOk()
            ->assertJsonPath('jobs.0.customer', 'Maria Lopez');

        $this->actingAs($this->pro)->postJson('/portal/contractor/api/reviews/request', ['appointment_id' => $job->id])->assertOk();
        Mail::assertQueued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail): bool => $mail->type === 'review_reminder' && $mail->user->is($this->customer)
            && str_contains(Typed::string($mail->render()), '/portal/client/appointments/'.$job->id.'?rate=1'));

        $this->actingAs($this->pro)->postJson('/portal/contractor/api/reviews/request', ['appointment_id' => $job->id])->assertStatus(429);
    }

    /** A review written on a Mississippi evening is that day's, not the next UTC day's. */
    public function test_the_trend_counts_reviews_on_the_day_they_were_written_here(): void
    {
        $this->travelTo(Date::parse('2026-09-25 12:00', 'America/Chicago'));
        $review = Review::rateCompany($this->company->id, $this->customer->id, 5, 'Great gate.');
        // 10:00 PM on Sep 24 in Biloxi is already Sep 25 in UTC.
        $review->forceFill(['created_at' => Date::parse('2026-09-24 22:00', 'America/Chicago')->utc()])->save();

        $trend = $this->actingAs($this->pro)->getJson('/portal/contractor/reviews')->assertOk()->json('trend');

        $this->assertSame([['date' => '2026-09-24', 'avg' => 5, 'count' => 1]], $trend);
    }

    /** A second job's rating said "Thanks for your review" while the public review stayed the first one. */
    public function test_a_second_rating_is_kept_on_the_job_and_the_customer_is_told(): void
    {
        $first = Appointment::create(['company_id' => $this->company->id, 'user_id' => $this->customer->id, 'status' => 'completed', 'scheduled_at' => now()->subDays(20), 'service_title' => 'Gate repair']);
        $second = Appointment::create(['company_id' => $this->company->id, 'user_id' => $this->customer->id, 'status' => 'completed', 'scheduled_at' => now()->subDays(2), 'service_title' => 'Fence stain']);

        $goesPublic = fn (Appointment $job): mixed => data_get($this->actingAs($this->customer)->get("/portal/client/appointments/{$job->id}")->viewData('appointment'), 'rating_goes_public');

        // The page says where the rating goes before the customer writes it.
        $this->assertTrue($goesPublic($first));
        $this->actingAs($this->customer)->postJson("/portal/client/appointments/{$first->id}/rate", ['stars' => 5])
            ->assertOk()->assertJsonPath('public_review', 'posted');
        $this->assertFalse($goesPublic($second));
        $this->actingAs($this->customer)->postJson("/portal/client/appointments/{$second->id}/rate", ['stars' => 2])
            ->assertOk()->assertJsonPath('public_review', 'kept');

        $this->assertSame(2, (int) $second->refresh()->rating);
        $this->assertEqualsWithDelta(5.0, (float) Review::query()->ofCompany($this->company->id)->sole()->stars, PHP_FLOAT_EPSILON);
    }

    /** The reviews page, the other door to rating, said nothing of it, and the kept rating vanished from the list. */
    public function test_the_reviews_page_says_where_a_second_rating_goes_and_lists_it(): void
    {
        $first = Appointment::create(['company_id' => $this->company->id, 'user_id' => $this->customer->id, 'status' => 'completed', 'scheduled_at' => now()->subDays(20), 'service_title' => 'Gate repair']);
        $second = Appointment::create(['company_id' => $this->company->id, 'user_id' => $this->customer->id, 'status' => 'completed', 'scheduled_at' => now()->subDays(2), 'service_title' => 'Fence stain']);
        $this->actingAs($this->customer)->postJson('/portal/client/reviews', ['appointment_id' => $first->id, 'stars' => 5])
            ->assertOk()->assertJsonPath('public_review', 'posted');
        $this->travel(2)->minutes();

        $page = fn (): TestResponse => $this->actingAs($this->customer)->get('/portal/client/reviews');
        $this->assertFalse(data_get($this->viewed($page(), 'pending')->firstWhere('appointment_id', $second->id), 'goes_public'));

        $this->actingAs($this->customer)->postJson('/portal/client/reviews', ['appointment_id' => $second->id, 'stars' => 2, 'comment' => 'Missed a spot.'])
            ->assertOk()->assertJsonPath('public_review', 'kept');

        $mine = $this->viewed($page(), 'mine');
        $this->assertSame([[false, 2, 'Fence stain'], [true, 5, null]], $mine->map(fn (mixed $r): array => [data_get($r, 'on_the_pros_page'), data_get($r, 'stars'), data_get($r, 'service_title')])->all());
    }
}
