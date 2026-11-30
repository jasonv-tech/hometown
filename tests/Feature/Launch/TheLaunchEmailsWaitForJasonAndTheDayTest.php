<?php

declare(strict_types=1);

namespace Tests\Feature\Launch;

use App\Mail\Launch\LaunchLetterMail;
use App\Mail\Launch\LaunchWelcomeMail;
use App\Models\User;
use App\Support\NewsStopToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Jason, 10 Nov: no email to the pros before December 1, and he sees a test of each first. Replies go to him, and
 * each one can be stopped.
 */
final class TheLaunchEmailsWaitForJasonAndTheDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_nothing_goes_out_while_they_are_off_or_before_the_day(): void
    {
        Mail::fake();
        $this->pro();

        config(['launch.emails' => false]);
        $this->travelTo('2026-12-01 10:00:00');
        $this->artisan('launch:send letter')->expectsOutputToContain('off')->assertSuccessful();

        config(['launch.emails' => true]);
        $this->travelTo('2026-11-30 10:00:00');
        $this->artisan('launch:send letter')->expectsOutputToContain('from 2026-12-01')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->assertDatabaseCount('launch_emails', 0);
    }

    public function test_on_the_day_each_pro_gets_the_letter_once(): void
    {
        Mail::fake();
        config(['launch.emails' => true]);
        $pro = $this->pro();
        $stopped = $this->pro(['news_emails_stopped_at' => now()]);
        User::factory()->create(['is_contractor' => false, 'is_active' => true]);

        $this->travelTo('2026-12-01 09:00:00');
        $this->artisan('launch:send letter')->assertSuccessful();
        $this->artisan('launch:send letter')->assertSuccessful();

        Mail::assertQueued(LaunchLetterMail::class, 1);
        Mail::assertQueued(LaunchLetterMail::class, static fn (LaunchLetterMail $mail): bool => $mail->hasTo($pro->email)
            && $mail->hasReplyTo('jvanzant@myhomet.com'));
        Mail::assertNotQueued(LaunchLetterMail::class, static fn (LaunchLetterMail $mail): bool => $mail->hasTo($stopped->email));
    }

    public function test_the_welcome_waits_a_day_then_reaches_new_pros_too(): void
    {
        Mail::fake();
        config(['launch.emails' => true]);
        $this->pro();

        $this->travelTo('2026-12-01 10:00:00');
        $this->artisan('launch:send welcome')->assertSuccessful();
        Mail::assertNothingQueued();

        $this->travelTo('2026-12-02 09:30:00');
        $this->artisan('launch:send welcome')->assertSuccessful();
        $this->pro();
        $this->artisan('launch:send welcome')->assertSuccessful();

        Mail::assertQueued(LaunchWelcomeMail::class, 2);
    }

    public function test_the_letter_reads_with_the_pros_name_the_address_and_a_way_to_stop(): void
    {
        $pro = $this->pro(['first_name' => 'Rosa']);
        $html = (new LaunchLetterMail($pro))->render();

        $this->assertStringContainsString('Hi, Rosa', $html);
        $this->assertStringContainsString('296 Beauvoir Rd', $html);
        $this->assertStringContainsString('myhomet.com/requests', $html);
        $this->assertStringContainsString('jvanzant@myhomet.com', $html);
        $this->assertStringNotContainsString('jasonv@', $html);
        $this->assertStringContainsString(route('email.news.stop', NewsStopToken::for($pro->id)), $html);

        $welcome = (new LaunchWelcomeMail($pro))->render();
        $this->assertStringContainsString('Welcome to Hometown Workforce, Rosa.', $welcome);
        $this->assertStringNotContainsStringIgnoringCase('free', strip_tags($welcome));
    }

    public function test_a_sample_goes_only_to_the_address_given(): void
    {
        Mail::fake();
        $this->pro();

        $this->artisan('launch:send letter --to=jason@example.test')->assertSuccessful();

        Mail::assertSent(LaunchLetterMail::class, static fn (LaunchLetterMail $mail): bool => $mail->hasTo('jason@example.test')
            && str_starts_with((string) $mail->envelope()->subject, '[Sample]'));
        Mail::assertSent(LaunchLetterMail::class, 1);
        $this->assertDatabaseCount('launch_emails', 0);
    }

    public function test_the_link_asks_and_the_button_or_the_mail_client_stops_them(): void
    {
        $pro = $this->pro();
        $token = NewsStopToken::for($pro->id);

        $this->get(route('email.news.stop', $token))->assertOk()->assertSee('Unsubscribe');
        $this->assertNull($pro->refresh()->news_emails_stopped_at, 'opening the link only asks');

        $this->post(route('email.news.stop.confirm', $token), ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertNotNull($pro->refresh()->news_emails_stopped_at);

        $this->get(route('email.news.stop', 'bm90LWEtdG9rZW4'))->assertNotFound();
    }

    /** @param array<string, mixed> $with */
    private function pro(array $with = []): User
    {
        return User::factory()->create(['is_contractor' => true, 'is_active' => true, 'created_at' => '2026-10-01 10:00:00', ...$with]);
    }
}
