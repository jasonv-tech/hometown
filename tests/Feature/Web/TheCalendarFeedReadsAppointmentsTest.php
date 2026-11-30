<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The .ics feed read start_time, end_time, service_type, description and
 * address; appointments have scheduled_at, time_estimate_minutes and the
 * service_* fields. Nothing hands out a feed token yet, so nobody hit it.
 */
final class TheCalendarFeedReadsAppointmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_scheduled_job_becomes_an_event(): void
    {
        $this->travelTo('2026-09-25 12:00:00');
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $company->forceFill(['ics_token' => 'feed-token'])->save();
        Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'scheduled_at' => '2026-09-26 14:00:00', 'time_estimate_minutes' => 90,
            'service_title' => 'Gate repair', 'service_address' => '100 Main St, Biloxi, MS',
        ]);

        $feed = $this->get("/ics/{$company->id}/feed-token.ics")->assertOk()->getContent();

        $this->assertStringContainsString('SUMMARY:Gate repair', (string) $feed);
        $this->assertStringContainsString('DTSTART:20260926T140000Z', (string) $feed);
        $this->assertStringContainsString('DTEND:20260926T153000Z', (string) $feed);
    }

    /** A job moved to a new time left the pro's calendar just when its time changed. */
    public function test_a_moved_job_stays_on_the_calendar(): void
    {
        $this->travelTo('2026-09-25 12:00:00');
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $company->forceFill(['ics_token' => 'feed-token'])->save();
        Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'rescheduled',
            'scheduled_at' => '2026-09-29 15:00:00', 'service_title' => 'Deck stain',
        ]);

        $this->get("/ics/{$company->id}/feed-token.ics")->assertOk()->assertSeeHtml('SUMMARY:Deck stain');
    }

    /**
     * A booking from a listing has no title of its own and showed as
     * "Appointment"; and every event was tentative, since no job is ever
     * "confirmed".
     */
    public function test_an_event_is_named_after_the_listing_and_is_tentative_only_until_accepted(): void
    {
        $this->travelTo('2026-09-25 12:00:00');
        $owner = User::factory()->create();
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $company->forceFill(['ics_token' => 'feed-token'])->save();
        $listing = Listing::create(['company_id' => $company->id, 'title' => 'Fence repair', 'price' => 180]);
        $job = fn (string $status, string $at): Appointment => Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'listing_id' => $listing->id,
            'status' => $status, 'scheduled_at' => $at,
        ]);
        $job('scheduled', '2026-09-26 14:00:00');
        $job('pending', '2026-09-27 14:00:00');

        $events = explode('BEGIN:VEVENT', (string) ($this->get("/ics/{$company->id}/feed-token.ics")->assertOk()->getContent()));

        $this->assertCount(3, $events, 'two events');
        $this->assertStringContainsString('SUMMARY:Fence repair', $events[1]);
        $this->assertStringContainsString('STATUS:CONFIRMED', $events[1]);
        $this->assertStringContainsString('STATUS:TENTATIVE', $events[2]);
    }
}
