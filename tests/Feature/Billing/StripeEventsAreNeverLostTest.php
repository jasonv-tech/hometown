<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Jobs\Billing\ProcessStripeBillingEventJob;
use App\Mail\Ops\OpsAlertMail;
use App\Models\StripeEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Override;
use RuntimeException;
use Tests\TestCase;

/** An event Stripe delivered is handled in the end, or the team hears about it; another webhook never hides it. */
final class StripeEventsAreNeverLostTest extends TestCase
{
    use RefreshDatabase;
    use StripeWebhookSigning;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['stripe.billing.webhook_secret' => 'whsec_billing', 'stripe.webhook_secret' => 'whsec_connect', 'ops.alert_email' => 'ops@example.test']);
        Queue::fake([ProcessStripeBillingEventJob::class]);
        Mail::fake();
    }

    public function test_an_event_left_unprocessed_is_queued_again_until_it_gives_up_and_the_team_hears(): void
    {
        StripeEvent::query()->create(['source' => 'billing', 'id' => 'evt_stuck', 'type' => 'invoice.paid', 'received_at' => now()]);
        $this->assertSame(0, Artisan::call('billing:retry-events'));
        Queue::assertNothingPushed();

        $this->travel(11)->minutes();
        $this->assertSame(0, Artisan::call('billing:retry-events'));
        Queue::assertPushed(ProcessStripeBillingEventJob::class, static fn (ProcessStripeBillingEventJob $job): bool => $job->eventId === 'evt_stuck');

        StripeEvent::of('billing', 'evt_stuck')->update(['attempts' => ProcessStripeBillingEventJob::GIVE_UP_AFTER - 1]);
        $job = new ProcessStripeBillingEventJob('evt_stuck');
        $failure = null;
        try {
            app()->call($job->handle(...));
        } catch (RuntimeException $runtimeException) {
            $failure = $runtimeException;
        }

        $this->assertInstanceOf(RuntimeException::class, $failure, 'the fake gateway has no such event');
        $job->failed($failure);
        Mail::assertSent(OpsAlertMail::class, static fn (OpsAlertMail $mail): bool => $mail->hasTo('ops@example.test') && str_contains($mail->title, 'evt_stuck'));
        Queue::fake([ProcessStripeBillingEventJob::class]);
        $this->assertSame(0, Artisan::call('billing:retry-events'));
        Queue::assertNothingPushed();

        $this->assertSame(0, Artisan::call('billing:retry-events', ['--event' => 'evt_stuck']));
        Queue::assertPushed(ProcessStripeBillingEventJob::class, 1);
        $this->assertSame(0, StripeEvent::of('billing', 'evt_stuck')->sole()->attempts);
    }

    public function test_an_event_recorded_but_never_queued_is_queued_when_stripe_sends_it_again(): void
    {
        StripeEvent::query()->create(['source' => 'billing', 'id' => 'evt_lost', 'type' => 'invoice.paid', 'received_at' => now()]);

        $this->postSigned($this, '/api/webhooks/stripe-billing', $this->billingEvent('evt_lost'), 'whsec_billing')
            ->assertOk()
            ->assertJsonMissingPath('duplicate');

        Queue::assertPushed(ProcessStripeBillingEventJob::class, 1);
    }

    public function test_the_same_event_on_the_connect_webhook_does_not_hide_it_from_billing(): void
    {
        $this->postSigned($this, '/api/webhooks/stripe', $this->billingEvent('evt_shared'), 'whsec_connect')->assertOk();
        $this->assertInstanceOf(Carbon::class, StripeEvent::of('connect', 'evt_shared')->sole()->processed_at);

        $this->postSigned($this, '/api/webhooks/stripe-billing', $this->billingEvent('evt_shared'), 'whsec_billing')
            ->assertOk()
            ->assertJsonMissingPath('duplicate');

        Queue::assertPushed(ProcessStripeBillingEventJob::class, static fn (ProcessStripeBillingEventJob $job): bool => $job->eventId === 'evt_shared');
    }
}
