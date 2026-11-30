<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\EmailSuppression;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Override;
use RuntimeException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Tests\TestCase;

/**
 * Two mailboxes that were never created, notifications@wfskills.com and another on the same domain, bounced daily for
 * weeks across four separate Mailables, three retries each. The first fix taught ONE of those Mailables to give up, so
 * the other three carried on. This is the check underneath all of them.
 */
final class EmailSuppressionTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_it_reads_the_address_out_of_a_permanent_rejection(): void
    {
        $this->assertSame(
            'notifications@wfskills.com',
            EmailSuppression::permanentlyRejected($this->bounce('notifications@wfskills.com')),
        );
    }

    /** The log named the address twice, once on its own and once inside the server's reply. */
    public function test_a_bounce_turns_email_off_and_logs_no_address(): void
    {
        $user = User::factory()->create(['email' => 'jane.porter@example.com', 'email_notifications' => true]);
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck']);
        $job = Appointment::create(['company_id' => $company->id, 'user_id' => $user->id, 'status' => 'scheduled', 'service_title' => 'Gate repair']);
        $logged = [];
        Event::listen(MessageLogged::class, function (MessageLogged $entry) use (&$logged): void {
            $logged[] = [$entry->message, $entry->context];
        });

        new AppointmentNotificationMail('accepted', $job, $user)->failed($this->bounce('jane.porter@example.com'));

        $this->assertFalse((bool) $user->refresh()->email_notifications);
        $this->assertSame(
            [['[AppointmentMail] Undeliverable address; email notifications off.', ['user_id' => $user->id, 'code' => '550 5.7.1']]],
            $logged,
        );
    }

    public function test_a_temporary_failure_is_left_alone_to_retry(): void
    {
        // Greylisting and a server that is briefly down must keep retrying.
        $soft = new UnexpectedResponseException(
            'Expected response code "250" but got code "451", with message '
            .'"451 4.7.1 <someone@example.com>: Try again later".',
        );
        $this->assertNull(EmailSuppression::permanentlyRejected($soft));
    }

    public function test_an_unrelated_failure_is_not_mistaken_for_a_bounce(): void
    {
        $this->assertNull(
            EmailSuppression::permanentlyRejected(new RuntimeException('Connection timed out')),
        );
    }

    public function test_a_bounced_address_is_remembered_case_insensitively(): void
    {
        EmailSuppression::add('Notifications@WFSkills.com', 'mailbox out of service');

        $this->assertTrue(EmailSuppression::has('notifications@wfskills.com'));
        $this->assertTrue(EmailSuppression::has('NOTIFICATIONS@wfskills.com'));
        $this->assertFalse(EmailSuppression::has('someone.else@wfskills.com'));
    }

    public function test_a_send_to_a_suppressed_address_never_leaves_the_app(): void
    {
        EmailSuppression::add('notifications@wfskills.com', 'mailbox out of service');

        // Mail::fake() would bypass the real pipeline, so assert through the
        // check the MessageSending listener actually calls.
        $this->assertTrue(EmailSuppression::blocks(['notifications@wfskills.com']));
        $this->assertFalse(EmailSuppression::blocks(['dana@example.test']));
    }

    public function test_one_bad_recipient_in_a_group_blocks_that_send(): void
    {
        EmailSuppression::add('old-inbox@wfskills.com', 'mailbox out of service');

        // The admin notice goes to a list; one dead address in it is what put
        // the whole job in failed_jobs, over and over.
        $this->assertTrue(EmailSuppression::blocks([
            'dispatch@example.test',
            'owner@example.test',
            'old-inbox@wfskills.com',
        ]));
    }

    public function test_an_empty_suppression_list_blocks_nothing(): void
    {
        // The guard must never become a reason mail stops going out.
        $this->assertFalse(EmailSuppression::blocks([
            'dispatch@example.test',
            'owner@example.test',
        ]));
        $this->assertFalse(EmailSuppression::has(null));
        $this->assertFalse(EmailSuppression::has(''));
    }

    private function bounce(string $address): UnexpectedResponseException
    {
        return new UnexpectedResponseException(
            'Expected response code "250/251/252" but got code "550", with message '
            ."\"550 5.7.1 <{$address}>: Recipient address rejected: Mailbox is out of service\".",
        );
    }
}
