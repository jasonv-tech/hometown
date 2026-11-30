<?php

declare(strict_types=1);

namespace Tests\Feature\Offer;

use App\Console\Commands\Offer\SendOfferEndNotices;
use App\Mail\OfferEndingMail;
use App\Models\EmailTemplate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * December 1 stays the end of the launch giveaway, so E1 ships the minimal kit of ADR-19: three emails to the
 * pros, two weeks before, three days before and on the day. Each goes once per pro, and only to pros who will actually
 * lose something.
 */
final class OfferEndNoticesTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.free_until' => '2026-12-01', 'offer.price_after' => '$24.99 a month, or $239.99 a year', 'offer.end_notices' => true]);
        Mail::fake();
    }

    public function test_each_stage_has_its_own_window(): void
    {
        $ends = CarbonImmutable::parse('2026-12-01');
        $at = fn (string $day): ?string => SendOfferEndNotices::stageFor($ends, CarbonImmutable::parse($day.' 10:00', 'America/Chicago'));

        $this->assertNull($at('2026-11-16'));
        $this->assertSame('14d', $at('2026-11-17'));
        $this->assertSame('14d', $at('2026-11-27'));
        $this->assertSame('3d', $at('2026-11-28'));
        $this->assertSame('3d', $at('2026-11-30'));
        $this->assertSame('0d', $at('2026-12-01'));
        $this->assertSame('0d', $at('2026-12-03'));
        $this->assertNull($at('2026-12-04'));
    }

    public function test_only_pros_who_will_lose_access_get_it(): void
    {
        $this->onDay('2026-11-17');
        $plain = $this->pro();
        // pays
        $this->pro(['app_tier2_active' => true]);
        // kept free by an admin
        $this->pro(['app_tier2_free_until' => '2027-03-01 00:00:00']);
        // suspended
        $this->pro(['is_active' => false]);
        // a customer
        User::factory()->create(['is_contractor' => false]);
        $bounced = $this->pro();
        DB::table('suppressed_emails')->insert(['email' => strtolower($bounced->email), 'reason' => '550 5.1.1', 'bounces' => 1, 'last_bounced_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $this->command('offer:send-end-notices')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(OfferEndingMail::class, fn (OfferEndingMail $m): bool => $m->hasTo($plain->email) && $m->template->key === 'offer_end_14d');
    }

    public function test_a_stage_goes_to_each_pro_once(): void
    {
        $this->onDay('2026-11-17');
        $this->pro();

        $this->command('offer:send-end-notices')->assertSuccessful();
        $this->onDay('2026-11-18');
        $this->command('offer:send-end-notices')->assertSuccessful();

        Mail::assertQueuedCount(1);
        $this->onDay('2026-11-28');
        $this->command('offer:send-end-notices')->assertSuccessful();
        Mail::assertQueuedCount(2);
    }

    public function test_a_paused_stage_waits_and_the_next_still_goes(): void
    {
        config(['offer.paused_stages' => ['3d']]);
        $this->pro();

        $this->onDay('2026-11-28');
        $this->command('offer:send-end-notices')->expectsOutputToContain('paused')->assertSuccessful();
        Mail::assertNothingQueued();

        $this->onDay('2026-12-01');
        $this->command('offer:send-end-notices')->assertSuccessful();
        Mail::assertQueuedCount(1);
        $this->assertSame(['0d'], DB::table('offer_notices')->pluck('stage')->all());
    }

    public function test_dry_sends_and_records_nothing(): void
    {
        $this->onDay('2026-11-17');
        $this->pro();

        $this->command('offer:send-end-notices --dry')->expectsOutputToContain('Would send 14d to 1 pros')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->assertSame(0, DB::table('offer_notices')->count());
    }

    public function test_the_switch_stops_them(): void
    {
        config(['offer.end_notices' => false]);
        $this->onDay('2026-11-17');
        $this->pro();

        $this->command('offer:send-end-notices')->assertSuccessful();

        Mail::assertNothingQueued();
    }

    public function test_the_email_names_both_plans_and_the_way_to_choose_one(): void
    {
        $user = $this->pro(['first_name' => 'Dana']);
        $template = EmailTemplate::query()->whereNull('company_id')->where('key', 'offer_end_14d')->firstOrFail();

        $mail = new OfferEndingMail($user, $template);
        $this->assertSame('Your free access ends December 1', $mail->envelope()->subject);
        $html = $mail->render();
        $this->assertStringContainsString('Hi Dana,', $html);
        $this->assertStringContainsString('<strong>Pro</strong>, $9.99 a month', $html);
        $this->assertStringContainsString('<strong>Workforce</strong>, $24.99 a month, or $239.99 a year', $html);
        $this->assertStringContainsString('<strong>Settings</strong> and tap <strong>Upgrade to Pro</strong>', $html);
        $this->assertStringContainsString(url('/faq/plan'), $html);
        // The app has no "Subscription" in Settings, and during the free period
        // the plan card cannot be tapped at all.
        $this->assertStringNotContainsString('Subscription', $html);
        $this->assertStringNotContainsString('TBD', $html);
    }

    public function test_the_emails_name_the_day_instead_of_counting_to_it(): void
    {
        $user = $this->pro(['first_name' => 'Dana']);

        foreach (['offer_end_14d', 'offer_end_3d', 'offer_end_0d'] as $key) {
            $template = EmailTemplate::query()->whereNull('company_id')->where('key', $key)->firstOrFail();
            $mail = new OfferEndingMail($user, $template);
            $text = $mail->envelope()->subject.' '.strip_tags($mail->render()).' '.OfferEndingMail::PREHEADERS[$key];

            // A late run, or a pro who joined in between, turns a count false.
            foreach (['two weeks', 'three days', '3 days', 'today', 'from now', 'tomorrow'] as $count) {
                $this->assertStringNotContainsStringIgnoringCase($count, $text, "{$key} counts days");
            }

            $this->assertStringContainsString('December 1', $text, "{$key} does not say the day");
        }
    }

    public function test_nothing_goes_out_while_the_price_reads_tbd(): void
    {
        config(['offer.price_after' => 'TBD']);
        $this->onDay('2026-11-17');
        $this->pro();

        $this->command('offer:send-end-notices')->expectsOutputToContain('TBD')->assertFailed();

        Mail::assertNothingQueued();
    }

    public function test_a_pro_who_joined_after_the_end_is_not_told_it_ended(): void
    {
        $this->onDay('2026-11-20');
        $before = $this->pro();
        $this->onDay('2026-12-02');
        $after = $this->pro();

        $this->command('offer:send-end-notices')->assertSuccessful();

        Mail::assertQueued(OfferEndingMail::class, fn (OfferEndingMail $mail): bool => $mail->user->is($before));
        Mail::assertNotQueued(OfferEndingMail::class, fn (OfferEndingMail $mail): bool => $mail->user->is($after));
    }

    public function test_robots_the_team_and_old_site_pros_who_have_not_come_back_are_left_out(): void
    {
        $this->onDay('2026-11-20');
        $pro = $this->pro();
        $this->pro(['left_out_of_numbers' => 'robot']);
        $this->pro(['left_out_of_numbers' => 'team']);
        $away = $this->pro(['imported_from' => User::IMPORTED_FROM_OLD_SITE, 'email_verified_at' => null]);
        $back = $this->pro(['imported_from' => User::IMPORTED_FROM_OLD_SITE, 'email_verified_at' => null]);
        $back->createToken('app');
        $this->onDay('2026-12-01');

        $this->command('offer:send-end-notices')->assertSuccessful();

        Mail::assertQueuedCount(2);
        Mail::assertQueued(OfferEndingMail::class, fn (OfferEndingMail $mail): bool => $mail->user->is($pro) && $mail->template->key === 'offer_end_0d');
        Mail::assertQueued(OfferEndingMail::class, fn (OfferEndingMail $mail): bool => $mail->user->is($back));
        Mail::assertNotQueued(OfferEndingMail::class, fn (OfferEndingMail $mail): bool => $mail->user->is($away));
    }

    public function test_the_rewrite_leaves_a_template_an_admin_edited(): void
    {
        $edited = EmailTemplate::query()->whereNull('company_id')->where('key', 'offer_end_3d')->firstOrFail();
        $edited->forceFill(['subject_line' => '3 days left of free access', 'body_markdown' => 'Written by hand in the admin.'])->save();
        $this->migrate('2026_09_25_000001_rewrite_the_free_access_emails.php', 'down');

        $this->assertSame('Written by hand in the admin.', $edited->refresh()->body_markdown);
        $untouched = EmailTemplate::query()->whereNull('company_id')->where('key', 'offer_end_14d')->firstOrFail();
        $this->assertStringContainsString('Settings → Subscription', (string) $untouched->body_markdown, 'the first version came back');

        $this->migrate('2026_09_25_000001_rewrite_the_free_access_emails.php');

        $this->assertSame('Written by hand in the admin.', $edited->refresh()->body_markdown);
        $this->assertStringContainsString('Upgrade to Pro', (string) $untouched->refresh()->body_markdown);
    }

    public function test_a_sample_says_in_its_subject_when_the_real_one_goes_out(): void
    {
        $this->onDay('2026-09-23');

        $this->command('offer:send-end-notices --stage=14d --to=abraham@example.test')
            ->expectsOutputToContain('it goes out to the pros on November 17')
            ->assertSuccessful();

        Mail::assertSent(OfferEndingMail::class, fn (OfferEndingMail $m): bool => $m->hasTo('abraham@example.test')
            && $m->envelope()->subject === '[Sample, goes out November 17] Your free access ends December 1');
        $this->assertSame(0, DB::table('offer_notices')->count());
    }

    /**
     * @param  array<string, bool|string|null>  $attributes
     */
    private function pro(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'is_contractor' => true, 'is_active' => true,
            'app_tier1_active' => false, 'app_tier2_active' => false,
            'app_tier1_free_until' => null, 'app_tier2_free_until' => null,
        ], $attributes));
    }

    private function onDay(string $day): void
    {
        $this->travelTo(CarbonImmutable::parse($day.' 10:00', 'America/Chicago'));
    }
}
