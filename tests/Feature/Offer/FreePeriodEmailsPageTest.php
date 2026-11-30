<?php

declare(strict_types=1);

namespace Tests\Feature\Offer;

use App\Mail\OfferEndingMail;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\TestCase;

/**
 * Admin → Free period emails: the three emails before the giveaway ends, when
 * each goes out, how many pros get it, the email itself in a frame, and a
 * sample to the admin's own inbox.
 */
final class FreePeriodEmailsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.free_until' => '2026-12-01', 'offer.price_after' => '$24.99 a month, or $239.99 a year', 'offer.end_notices' => true]);
        $this->onDay('2026-09-24');
        $this->admin = User::factory()->create(['role' => 'super_admin', 'first_name' => 'Ana']);
    }

    public function test_the_page_lists_the_three_emails_with_their_subject_and_day(): void
    {
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices/3d')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('offer-notices/show', false)
                ->where('stage', '3d')
                ->where('ends_on', 'December 1, 2026')
                ->where('emails.0.subject', 'Your free access ends December 1')
                ->where('emails.0.goes_out', 'Tuesday, November 17, 10:00 AM Central')
                ->where('emails.0.status', 'scheduled')
                ->where('emails.1.subject', 'Reminder: your free access ends December 1')
                ->where('emails.1.goes_out_short', 'Nov 28')
                ->where('emails.2.subject', 'Your free access has ended')
                ->where('emails.2.goes_out', 'Tuesday, December 1, 10:00 AM Central'));
    }

    public function test_it_counts_the_pros_who_would_get_it_the_way_the_command_does(): void
    {
        $this->pro();
        $this->pro();
        $this->pro(['app_tier2_active' => true]);
        $this->pro(['app_tier2_free_until' => '2027-03-01']);
        $bounced = $this->pro();
        DB::table('suppressed_emails')->insert(['email' => strtolower($bounced->email), 'reason' => '550 5.1.1', 'bounces' => 1, 'last_bounced_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $this->command('offer:send-end-notices', ['--stage' => '14d', '--dry' => true])
            ->expectsOutputToContain('Would send 14d to 2 pros');
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices/14d')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('emails.0.waiting', 2)->where('emails.0.sent_count', 0));
    }

    public function test_once_it_goes_out_the_page_says_to_how_many_and_when(): void
    {
        Mail::fake();
        $this->pro();
        $this->pro();
        $this->onDay('2026-11-17', '10:00');
        $this->command('offer:send-end-notices')->assertSuccessful();
        $this->pro();

        $this->onDay('2026-11-18');
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices/14d')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('emails.0.status', 'sent')
                ->where('emails.0.sent_count', 2)
                ->where('emails.0.sent_on', 'November 17')
                ->where('emails.0.waiting', 1)
                ->where('emails.1.status', 'scheduled'));
    }

    public function test_the_frame_shows_the_email_written_to_the_admin_with_links_in_a_new_tab(): void
    {
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices/14d/html')->assertOk()->assertSeeHtml('Hi Ana,')->assertSeeHtml('<base target="_blank">')->assertSeeHtml(url('/faq/plan'));
    }

    public function test_the_frame_follows_the_admin_theme_instead_of_the_computer(): void
    {
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices/0d/html?theme=light')->assertDontSeeHtml('@media (prefers-color-scheme: dark)')->assertSeeHtml('@media not all')->assertSeeHtml('<meta name="color-scheme" content="light">');
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices/0d/html?theme=dark')->assertSeeHtml('@media all {');
        // The email the pros get keeps following their own setting.
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices/0d/html')->assertSeeHtml('@media (prefers-color-scheme: dark)');
    }

    public function test_without_an_end_date_nothing_is_scheduled_and_the_email_still_reads_right(): void
    {
        config(['offer.free_until' => '']);

        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices/14d')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('ends_on', null)
                ->where('emails.0.status', 'unscheduled')
                ->where('emails.0.goes_out', null)
                ->where('emails.0.subject', 'Your free access ends December 1'));
    }

    public function test_a_sample_goes_to_the_admin_with_the_day_in_the_subject(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)->from('/dashboard/v2/offer-notices/3d')
            ->post('/dashboard/v2/offer-notices/3d/sample')
            ->assertRedirect('/dashboard/v2/offer-notices/3d')
            ->assertSessionHasNoErrors();

        Mail::assertSent(OfferEndingMail::class, fn (OfferEndingMail $mail): bool => $mail->hasTo($this->admin->email)
            && $mail->envelope()->subject === '[Sample, goes out November 28] Reminder: your free access ends December 1');
        $this->assertDatabaseCount('offer_notices', 0);
    }

    public function test_no_sample_without_an_end_date(): void
    {
        Mail::fake();
        config(['offer.free_until' => '']);

        $this->actingAs($this->admin)->post('/dashboard/v2/offer-notices/14d/sample')->assertSessionHasErrors('sample');
        Mail::assertNothingOutgoing();
    }

    public function test_the_menu_link_opens_the_email_that_goes_out_next(): void
    {
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices')->assertRedirect('/dashboard/v2/offer-notices/14d');

        $this->onDay('2026-11-29');
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices')->assertRedirect('/dashboard/v2/offer-notices/3d');

        $this->onDay('2026-12-20');
        $this->actingAs($this->admin)->get('/dashboard/v2/offer-notices')->assertRedirect('/dashboard/v2/offer-notices/0d');
    }

    public function test_only_admins_get_in(): void
    {
        $this->get('/dashboard/v2/offer-notices/14d')->assertRedirect('/admin/login');
        $this->get('/dashboard/v2/offer-notices/14d/html')->assertRedirect('/admin/login');
        $this->actingAs($this->pro())->post('/dashboard/v2/offer-notices/14d/sample')->assertRedirect('/admin/login');
    }

    private function onDay(string $day, string $time = '12:00'): void
    {
        $this->travelTo(CarbonImmutable::parse("{$day} {$time}", 'America/Chicago'));
    }

    /**
     * @param  array<string, bool|string>  $attributes
     */
    private function pro(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'is_contractor' => true, 'is_active' => true,
            'app_tier1_active' => false, 'app_tier2_active' => false,
            'app_tier1_free_until' => null, 'app_tier2_free_until' => null,
        ], $attributes));
    }
}
