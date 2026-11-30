<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Mail\Ops\StripeMeterAlertMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * Stripe reports a meter it could not count through a thin event: the team hears about it by
 * mail and in the ops log, with its own secret; anything else on that destination is only recorded.
 */
final class StripeThinWebhookAlertTest extends TestCase
{
    use RefreshDatabase;
    use StripeWebhookSigning;

    private const string URI = '/api/webhooks/stripe-thin';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['stripe.billing.thin_webhook_secret' => 'whsec_thin', 'ops.alert_email' => 'ops@example.test']);
        Mail::fake();
    }

    public function test_a_meter_error_report_mails_the_team(): void
    {
        $this->postSigned($this, self::URI, $this->thinEvent('evt_thin_1', 'v1.billing.meter.error_report_triggered'), 'whsec_thin')->assertOk();

        Mail::assertSent(StripeMeterAlertMail::class, fn (StripeMeterAlertMail $mail): bool => $mail->hasTo('ops@example.test') && $mail->eventType === 'v1.billing.meter.error_report_triggered');
        $this->assertDatabaseHas('stripe_events', ['id' => 'evt_thin_1', 'source' => 'thin']);
    }

    public function test_an_event_for_a_meter_that_does_not_exist_mails_the_team(): void
    {
        $this->postSigned($this, self::URI, $this->thinEvent('evt_thin_2', 'v1.billing.meter.no_meter_found'), 'whsec_thin')->assertOk();

        Mail::assertSent(StripeMeterAlertMail::class, 1);
    }

    public function test_the_same_alert_twice_mails_once(): void
    {
        $event = $this->thinEvent('evt_thin_3', 'v1.billing.meter.error_report_triggered');
        $this->postSigned($this, self::URI, $event, 'whsec_thin')->assertOk();
        $this->postSigned($this, self::URI, $event, 'whsec_thin')->assertOk();

        Mail::assertSent(StripeMeterAlertMail::class, 1);
    }

    public function test_another_type_is_recorded_without_mail(): void
    {
        $this->postSigned($this, self::URI, $this->thinEvent('evt_thin_4', 'v2.core.account.updated'), 'whsec_thin')->assertOk();

        Mail::assertNothingSent();
        $this->assertDatabaseHas('stripe_events', ['id' => 'evt_thin_4', 'source' => 'thin']);
    }

    public function test_a_wrong_signature_or_a_missing_secret_is_refused(): void
    {
        $this->postSigned($this, self::URI, $this->thinEvent('evt_thin_5', 'v1.billing.meter.no_meter_found'), 'whsec_forged')->assertStatus(400);
        config(['stripe.billing.thin_webhook_secret' => null]);
        $this->postSigned($this, self::URI, $this->thinEvent('evt_thin_6', 'v1.billing.meter.no_meter_found'), 'whsec_thin')->assertStatus(503);

        Mail::assertNothingSent();
    }
}
