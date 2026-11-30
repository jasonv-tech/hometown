<?php

declare(strict_types=1);

namespace Tests\Feature\Webhooks;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Events\Crm\PaymentReceived;
use App\Models\Company;
use App\Models\Payment;
use App\Models\StripeAccount;
use App\Models\StripeEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Override;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Stripe retries a webhook until it gets a 2xx. The controller wrote the event id to the cache before handling it and
 * answered 200 whatever happened, so an event whose handler failed was never tried again, and forty-eight hours later
 * the same id could be applied twice. More in docs/internal/audit/StripeEventIdempotencyTest.md.
 */
final class StripeEventIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private const string SECRET = 'whsec_test_secret';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['stripe.webhook_secret' => self::SECRET]);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return TestResponse<Response>
     */
    public static function send(TestCase $test, array $event): TestResponse
    {
        $payload = (string) json_encode($event + ['object' => 'event']);
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", self::SECRET);

        return $test->call('POST', '/api/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    public function test_the_same_event_twice_is_applied_once(): void
    {
        Event::fake([PaymentReceived::class]);
        $payment = $this->payment();

        self::send($this, $this->succeeded())->assertOk()->assertExactJson(['received' => true]);
        self::send($this, $this->succeeded())->assertOk()->assertExactJson(['received' => true, 'duplicate' => true]);

        Event::assertDispatchedTimes(PaymentReceived::class, 1);
        $this->assertSame(1, StripeEvent::count());
        $fresh = $payment->fresh();
        $this->assertSame(PaymentStatus::Succeeded, $fresh?->status);
        $this->assertSame('visa', $fresh->method_brand);
        $this->assertSame('4242', $fresh->method_last4);
    }

    public function test_an_event_whose_handler_failed_is_answered_500_and_applied_on_the_retry(): void
    {
        $payment = $this->payment();
        $failOnce = true;
        Event::listen(PaymentReceived::class, function () use (&$failOnce): void {
            if ($failOnce) {
                $failOnce = false;
                throw new RuntimeException('mail server down');
            }
        });

        self::send($this, $this->succeeded())->assertStatus(500);
        $this->assertNull(StripeEvent::query()->findOrFail('evt_succeeded_1')->processed_at);
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status, 'the failed attempt left nothing half-done');

        self::send($this, $this->succeeded())->assertOk()->assertExactJson(['received' => true]);
        $this->assertSame(PaymentStatus::Succeeded, $payment->refresh()->status);
        $processed = StripeEvent::query()->findOrFail('evt_succeeded_1');
        $this->assertInstanceOf(Carbon::class, $processed->processed_at);
    }

    public function test_a_bad_signature_is_refused_and_not_recorded(): void
    {
        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => 't='.time().',v1=deadbeef',
            'CONTENT_TYPE' => 'application/json',
        ], (string) json_encode($this->succeeded()))->assertStatus(400);

        $this->assertSame(0, StripeEvent::count());
    }

    public function test_account_updates_keep_the_requirements_and_a_deauthorization_finds_the_account_from_the_event(): void
    {
        $payment = $this->payment();
        $account = StripeAccount::create([
            'company_id' => $payment->company_id, 'account_id' => 'acct_123',
            'charges_enabled' => false, 'payouts_enabled' => false, 'details_submitted' => false,
        ]);

        self::send($this, ['id' => 'evt_account_1', 'type' => 'account.updated', 'account' => 'acct_123', 'data' => ['object' => [
            'id' => 'acct_123', 'object' => 'account', 'charges_enabled' => true, 'payouts_enabled' => true,
            'details_submitted' => true, 'requirements' => ['currently_due' => ['external_account']],
        ]]])->assertOk();

        $this->assertTrue((bool) $account->refresh()->charges_enabled);
        $this->assertSame(['currently_due' => ['external_account']], $account->refresh()->requirements);

        // The object of a deauthorization is the platform's application, not
        // the account: the account is on the event.
        self::send($this, ['id' => 'evt_deauth_1', 'type' => 'account.application.deauthorized', 'account' => 'acct_123', 'data' => ['object' => [
            'id' => 'ca_platform_app', 'object' => 'application',
        ]]])->assertOk();

        $this->assertNotNull($account->refresh()->disconnected_at);
    }

    private function payment(): Payment
    {
        $owner = User::create([
            'first_name' => 'Pro', 'last_name' => 'Owner', 'email' => uniqid('o').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);

        return Payment::create([
            'company_id' => $company->id, 'provider' => 'stripe', 'provider_payment_id' => 'pi_123',
            'amount_cents' => 10000, 'currency' => 'USD',
            'status' => PaymentStatus::Pending->value, 'payment_type' => PaymentType::Final->value,
        ]);
    }

    /**
     * @return array{id: string, type: string, data: array{object: array{id: string, object: string, amount: int, payment_method_details: array{card: array{brand: string, last4: string}}}}}
     */
    private function succeeded(string $id = 'evt_succeeded_1'): array
    {
        return ['id' => $id, 'type' => 'payment_intent.succeeded', 'data' => ['object' => [
            'id' => 'pi_123', 'object' => 'payment_intent', 'amount' => 10000,
            'payment_method_details' => ['card' => ['brand' => 'visa', 'last4' => '4242']],
        ]]];
    }
}
