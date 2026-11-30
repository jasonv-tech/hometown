<?php

declare(strict_types=1);

namespace Tests\Feature\Ops;

use App\Jobs\Ops\FailOnPurposeJob;
use App\Mail\Ops\FailedJobsAlertMail;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Override;
use Tests\TestCase;

/**
 * Production had 70 failed jobs and nobody had been told about one of them.
 * A new failure now reaches a person within fifteen minutes; the ones that
 * were already there are not reported again.
 */
final class CheckFailedJobsAlertsTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['ops.alert_email' => 'ops@example.test']);
    }

    public function test_the_failures_already_there_are_not_reported_as_new(): void
    {
        $this->failed('ai', 'old one');

        $this->command('ops:check-failed-jobs')->assertSuccessful();

        Mail::assertNothingOutgoing();
    }

    public function test_a_new_failure_is_reported_once(): void
    {
        $this->failed('ai', 'old one');
        $this->command('ops:check-failed-jobs');

        $this->failed('notifications', 'SMTP 550 mailbox unavailable');
        $this->command('ops:check-failed-jobs')->assertSuccessful();
        $this->command('ops:check-failed-jobs')->assertSuccessful();

        Mail::assertSent(FailedJobsAlertMail::class, 1);
        Mail::assertSent(FailedJobsAlertMail::class, fn (FailedJobsAlertMail $mail): bool => $mail->hasTo('ops@example.test')
            && $mail->newFailures === 1
            && $mail->total === 2
            && ($mail->failures[0]['queue'] ?? null) === 'notifications'
            && str_contains($mail->failures[0]['error'] ?? '', 'SMTP 550'));
    }

    public function test_the_job_that_fails_on_purpose_fails_and_is_reported(): void
    {
        config(['queue.default' => 'database']);
        $this->command('ops:check-failed-jobs');

        $this->command('ops:fail-on-purpose')->assertSuccessful();
        $this->command('queue:work', ['--stop-when-empty' => true, '--sleep' => 0, '--memory' => 4096])->assertSuccessful();
        $this->command('ops:check-failed-jobs')->assertSuccessful();

        Mail::assertSent(FailedJobsAlertMail::class, fn (FailedJobsAlertMail $mail): bool => str_contains($mail->failures[0]['error'] ?? '', 'fails on purpose'));
        $this->assertSame(FailOnPurposeJob::class, data_get(json_decode(Typed::string(DB::table('failed_jobs')->value('payload')), true), 'displayName'));
    }

    public function test_without_an_address_the_alert_still_reaches_the_ops_log(): void
    {
        config(['ops.alert_email' => null]);
        $this->command('ops:check-failed-jobs');
        $this->failed('ai', 'model timeout');

        $this->command('ops:check-failed-jobs')->expectsOutputToContain('1 new failed job(s)')->assertSuccessful();

        Mail::assertNothingOutgoing();
    }

    private function failed(string $queue, string $error): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => $queue,
            'payload' => '{}',
            'exception' => "RuntimeException: {$error}\n#0 /var/www/app.php(1)",
            'failed_at' => now(),
        ]);
    }
}
