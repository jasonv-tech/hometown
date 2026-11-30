<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Jobs\Billing\ProcessStripeBillingEventJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\TestCase;

/**
 * The Billing webhook has its own secret: an unsigned or wrongly signed body is refused, the
 * Connect secret does not open it, and with no secret configured it answers 503 rather than
 * accepting anything.
 */
final class StripeBillingWebhookSignatureTest extends TestCase
{
    use RefreshDatabase;
    use StripeWebhookSigning;

    private const string URI = '/api/webhooks/stripe-billing';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['stripe.webhook_secret' => 'whsec_connect', 'stripe.billing.webhook_secret' => 'whsec_billing']);
        Queue::fake();
    }

    public function test_a_wrong_signature_is_refused(): void
    {
        $this->postSigned($this, self::URI, $this->billingEvent('evt_b_1'), 'whsec_forged')->assertStatus(400);
        $this->assertDatabaseCount('stripe_events', 0);
    }

    public function test_the_connect_secret_does_not_open_the_billing_webhook(): void
    {
        $this->postSigned($this, self::URI, $this->billingEvent('evt_b_2'), 'whsec_connect')->assertStatus(400);
        Queue::assertNothingPushed();
    }

    public function test_without_a_secret_it_answers_503(): void
    {
        config(['stripe.billing.webhook_secret' => null]);

        $this->postSigned($this, self::URI, $this->billingEvent('evt_b_3'), 'whsec_billing')->assertStatus(503);
    }

    public function test_a_signed_event_is_recorded_and_queued_on_billing(): void
    {
        $this->postSigned($this, self::URI, $this->billingEvent('evt_b_4'), 'whsec_billing')->assertOk();

        $this->assertDatabaseHas('stripe_events', ['id' => 'evt_b_4', 'type' => 'invoice.paid', 'source' => 'billing']);
        Queue::assertPushedOn('billing', ProcessStripeBillingEventJob::class);
    }
}
