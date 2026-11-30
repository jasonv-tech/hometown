<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Jobs\Billing\ProcessStripeBillingEventJob;
use App\Models\StripeEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\TestCase;

/** Stripe delivers an event again until it hears 2xx: the same id makes one row and one job, and is handled once. */
final class StripeBillingEventOnceTest extends TestCase
{
    use RefreshDatabase;
    use StripeWebhookSigning;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['stripe.billing.webhook_secret' => 'whsec_billing']);
        Queue::fake();
    }

    public function test_the_same_event_twice_is_one_row_and_one_job_and_after_it_is_handled_a_duplicate(): void
    {
        $this->postSigned($this, '/api/webhooks/stripe-billing', $this->billingEvent('evt_once'), 'whsec_billing')->assertOk();
        $this->postSigned($this, '/api/webhooks/stripe-billing', $this->billingEvent('evt_once'), 'whsec_billing')->assertOk();

        $this->assertSame(1, StripeEvent::of('billing', 'evt_once')->count());
        Queue::assertPushed(ProcessStripeBillingEventJob::class, 1);

        StripeEvent::of('billing', 'evt_once')->update(['processed_at' => now()]);
        Cache::flush();
        $this->postSigned($this, '/api/webhooks/stripe-billing', $this->billingEvent('evt_once'), 'whsec_billing')
            ->assertOk()
            ->assertJsonPath('duplicate', true);
        Queue::assertPushed(ProcessStripeBillingEventJob::class, 1);
    }

    public function test_the_job_handles_an_event_once_even_if_it_runs_twice(): void
    {
        StripeEvent::query()->create(['source' => 'billing', 'id' => 'evt_job', 'type' => 'customer.created', 'received_at' => now()]);

        // Queue::fake() catches dispatch_sync too, so the worker's call is made by hand.
        app()->call([new ProcessStripeBillingEventJob('evt_job'), 'handle']);
        $first = StripeEvent::of('billing', 'evt_job')->sole()->processed_at;
        $this->travel(5)->minutes();
        app()->call([new ProcessStripeBillingEventJob('evt_job'), 'handle']);

        $second = StripeEvent::of('billing', 'evt_job')->sole()->processed_at;
        $this->assertInstanceOf(Carbon::class, $first);
        $this->assertInstanceOf(Carbon::class, $second);
        $this->assertTrue($first->equalTo($second));
    }
}
