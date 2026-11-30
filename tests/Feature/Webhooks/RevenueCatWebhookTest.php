<?php

declare(strict_types=1);

namespace Tests\Feature\Webhooks;

use App\Models\RevenueCatEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * RevenueCat grants the paid tiers, so its webhook is a door to free subscriptions. The token was compared with `!==`,
 * which leaks through timing how much of a guess was right; and a delivery RevenueCat retried was applied again every
 * time. More in docs/internal/audit/RevenueCatWebhookTest.md.
 */
final class RevenueCatWebhookTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.revenuecat.webhook_secret' => $this->secret()]);
    }

    public function test_without_a_configured_secret_nothing_is_accepted(): void
    {
        config(['services.revenuecat.webhook_secret' => null]);

        $this->deliver(['id' => 'evt-1', 'type' => 'INITIAL_PURCHASE', 'app_user_id' => '1'])->assertStatus(503);
    }

    public function test_a_wrong_token_is_refused_even_when_only_the_end_differs(): void
    {
        $user = $this->user();

        $this->deliver(['id' => 'evt-1', 'type' => 'INITIAL_PURCHASE', 'app_user_id' => (string) $user->id, 'entitlement_ids' => ['workforce']], substr($this->secret(), 0, -1).'x')
            ->assertUnauthorized();

        $this->assertFalse((bool) $user->refresh()->app_tier2_active);
    }

    public function test_the_same_event_twice_is_applied_once(): void
    {
        $user = $this->user();
        $event = ['id' => 'evt-renewal-1', 'type' => 'RENEWAL', 'app_user_id' => (string) $user->id, 'entitlement_ids' => ['workforce']];

        $this->travelTo('2026-09-23 10:00:00');
        $this->deliver($event)->assertOk()->assertJson(['status' => 'ok']);
        $syncedAt = $user->refresh()->app_entitlements_synced_at;

        $this->travelTo('2026-09-23 10:05:00');
        $this->deliver($event)->assertOk()->assertExactJson(['status' => 'duplicate']);

        $this->assertSame(1, RevenueCatEvent::count());
        $this->assertTrue($user->refresh()->app_entitlements_synced_at?->equalTo($this->present($syncedAt)), 'the user was not touched again');
        $this->assertTrue((bool) $user->refresh()->app_tier2_active);
    }

    public function test_an_event_whose_first_delivery_failed_is_applied_on_the_retry(): void
    {
        $user = $this->user();
        RevenueCatEvent::create([
            'id' => 'evt-failed-1', 'type' => 'INITIAL_PURCHASE', 'app_user_id' => (string) $user->id,
            'received_at' => now()->subMinute(), 'processed_at' => null, 'error' => 'database went away',
        ]);

        $this->deliver(['id' => 'evt-failed-1', 'type' => 'INITIAL_PURCHASE', 'app_user_id' => (string) $user->id, 'entitlement_ids' => ['productivity']])
            ->assertOk()->assertJson(['status' => 'ok']);

        $this->assertTrue((bool) $user->refresh()->app_tier1_active);
        $this->assertNotNull(RevenueCatEvent::query()->findOrFail('evt-failed-1')->processed_at);
    }

    public function test_an_event_without_an_id_is_refused(): void
    {
        $user = $this->user();

        $this->deliver(['type' => 'INITIAL_PURCHASE', 'app_user_id' => (string) $user->id, 'entitlement_ids' => ['workforce']])
            ->assertStatus(422);

        $this->assertFalse((bool) $user->refresh()->app_tier2_active);
        $this->assertSame(0, RevenueCatEvent::count());
    }

    public function test_an_expiration_takes_the_plan_away(): void
    {
        $user = $this->subscriber();

        $this->deliver($this->sample('EXPIRATION', $user, -1, ['expiration_reason' => 'UNSUBSCRIBE']))->assertOk();

        $user->refresh();
        $this->assertFalse((bool) $user->app_tier2_active);
        $this->assertFalse((bool) $user->app_tier1_active);
        $this->assertSame([], $user->app_entitlements);
    }

    public function test_a_refund_takes_the_plan_away(): void
    {
        $user = $this->subscriber();

        $this->deliver($this->sample('CANCELLATION', $user, -15, ['cancel_reason' => 'CUSTOMER_SUPPORT']))->assertOk();

        $this->assertFalse((bool) $user->refresh()->app_tier2_active);
    }

    public function test_turning_off_auto_renew_keeps_the_plan_until_it_ends(): void
    {
        $user = $this->subscriber();

        $this->deliver($this->sample('CANCELLATION', $user, 60 * 24 * 20, ['cancel_reason' => 'UNSUBSCRIBE']))->assertOk();

        $user->refresh();
        $this->assertTrue((bool) $user->app_tier2_active);
        $this->assertSame(['workforce'], $user->app_entitlements);
    }

    public function test_a_test_store_purchase_unlocks_nothing(): void
    {
        // RevenueCat's Test Store: a development build with the test key buys
        // without paying. Its events reach production like any other.
        $user = $this->user();

        $this->deliver($this->sample('INITIAL_PURCHASE', $user, 60 * 24 * 365, ['store' => 'TEST_STORE', 'environment' => 'SANDBOX']))
            ->assertStatus(202);

        $this->assertFalse((bool) $user->refresh()->app_tier2_active);
    }

    public function test_an_app_store_sandbox_purchase_still_counts(): void
    {
        // App Review buys in Apple's sandbox with a real account and needs the plan.
        $user = $this->user();

        $this->deliver($this->sample('INITIAL_PURCHASE', $user, 60 * 24 * 30, ['store' => 'APP_STORE', 'environment' => 'SANDBOX']))
            ->assertOk();

        $this->assertTrue((bool) $user->refresh()->app_tier2_active);
    }

    public function test_a_renewal_after_an_expiration_gives_the_plan_back(): void
    {
        $user = $this->subscriber();
        $this->deliver($this->sample('EXPIRATION', $user, -1))->assertOk();

        $this->deliver($this->sample('RENEWAL', $user, 60 * 24 * 30))->assertOk();

        $this->assertTrue((bool) $user->refresh()->app_tier2_active);
    }

    /** Built here so no key-like literal sits in the repo. */
    private function secret(): string
    {
        return 'rc-'.str_repeat('test', 5);
    }

    private function user(): User
    {
        return User::create([
            'first_name' => 'Sub', 'last_name' => 'Scriber', 'email' => 'sub@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return TestResponse<Response>
     */
    private function deliver(array $event, ?string $token = null): TestResponse
    {
        $token ??= $this->secret();

        return $this->withToken($token)->postJson('/api/iap/revenuecat-webhook', ['event' => $event]);
    }

    private function subscriber(): User
    {
        $user = $this->user();
        $user->forceFill(['app_entitlements' => ['workforce'], 'app_tier1_active' => true, 'app_tier2_active' => true])->save();

        return $user;
    }

    /** RevenueCat's sample events (docs: integrations/webhooks/sample-events), with the app's ids.
     * @param  array<string, string>  $extra
     * @return array{id: string, type: string, app_user_id: string, entitlement_id: null, entitlement_ids: array{string}, product_id: string, environment: string, event_timestamp_ms: int, expiration_at_ms: int, ...<string, string>}
     */
    private function sample(string $type, User $user, int $expiresInMinutes, array $extra = []): array
    {
        return [
            'id' => uniqid('evt-'), 'type' => $type, 'app_user_id' => (string) $user->id,
            'entitlement_id' => null, 'entitlement_ids' => ['workforce'],
            'product_id' => 'htw_workforce_monthly', 'environment' => 'PRODUCTION',
            'event_timestamp_ms' => now()->getTimestampMs(),
            'expiration_at_ms' => now()->addMinutes($expiresInMinutes)->getTimestampMs(),
        ] + $extra;
    }
}
