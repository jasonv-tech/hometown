<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Actions\Entitlements\EntitlementWriter;
use App\Actions\Store\StartPluginCheckoutAction;
use App\Contracts\Billing\BillingGatewayContract;
use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Domain\Store\PluginManifestValidator;
use App\Enums\Entitlements\EntitlementSource;
use App\Enums\Store\PluginInstallStatus;
use App\Jobs\Billing\ProcessStripeBillingEventJob;
use App\Models\Entitlement;
use App\Models\Platform\BillingCustomer;
use App\Models\Store\Plugin;
use App\Models\Store\PluginInstall;
use App\Models\StripeEvent;
use App\Models\User;
use Database\Seeders\PluginSeeder;
use Database\Seeders\PluginTranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Override;
use Tests\Support\FakeBillingGateway;
use Tests\TestCase;

/**
 * Jason, 7-nov: the tools of the $24.99 plan are sold on their own to free accounts, once, and a tool that runs on AI
 * charges for its AI by the month on top, "so devs can get an upfront sale price then monthly pay if they use tokens".
 * The sale is a Stripe Checkout in payment mode with an invoice, so the developer's share and a refund take the path
 * a subscription's already takes.
 */
final class ToolsSoldOnceWithTheirAiByTheMonthTest extends TestCase
{
    use RefreshDatabase;

    private FakeBillingGateway $stripe;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // After the launch giveaway, so a free account holds only what it buys.
        $this->travelTo(Carbon::parse('2026-12-02 10:00', 'America/Chicago'));
        $this->seed([PluginSeeder::class, PluginTranslationSeeder::class]);
        Plugin::query()->where('slug', 'receipt-scanner')->update(['stripe_one_time_price_id' => 'price_receipts_once', 'stripe_ai_price_id' => 'price_receipts_ai']);
        $this->stripe = new FakeBillingGateway;
        $this->app->instance(BillingGatewayContract::class, $this->stripe);
        config(['stripe.platform_secret' => 'sk_test_fake']);
    }

    public function test_a_free_account_sees_the_price_once_and_the_ai_by_the_month(): void
    {
        $card = $this->card($this->pro(), 'receipt-scanner');

        $this->assertSame(['one_time', 199, 199, true, false, false, false], [$card['pricing_model'], $card['one_time_price_cents'], $card['ai_monthly_price_cents'], $card['sells_ai'], $card['entitled'], $card['included'], $card['ai_entitled']]);
    }

    public function test_an_older_app_is_not_sent_a_price_it_cannot_show(): void
    {
        $slugs = array_column($this->actingAs($this->pro())->getJson('/api/app/plugins', ['X-App-Version' => '1.6.4'])->assertOk()->json('data'), 'slug');

        $this->assertNotContains('receipt-scanner', $slugs);
        $this->assertNotContains('customers', $slugs);
        $this->assertContains('photo-estimate-ai', $slugs);
    }

    public function test_buying_it_owns_it_for_good_and_puts_it_on_the_home(): void
    {
        $pro = $this->pro();
        $this->actingAs($pro)->postJson('/api/app/plugins/receipt-scanner/activate', [], ['X-App-Version' => '1.7.0', 'Idempotency-Key' => 'k1'])
            ->assertStatus(402)->assertJsonPath('message', 'This add-on is bought once before it turns on.');

        $url = app(StartPluginCheckoutAction::class)->execute($pro, $this->plugin('receipt-scanner'));
        $this->assertNotNull($url);
        $this->assertSame(['pluginPurchase', 'cus_pro', 'price_receipts_once', $pro->id, 'plugin.receipt-scanner'], array_values(array_filter($this->stripe->calls, static fn (array $call): bool => $call[0] === 'pluginPurchase'))[0]);

        $this->paid($pro, 'pi_receipts');

        $this->assertTrue(app(EntitlementResolverContract::class)->has($pro, 'plugin.receipt-scanner'));
        $this->assertNull(Entitlement::query()->heldBy($pro)->where('feature', 'plugin.receipt-scanner')->sole()->ends_at, 'bought once is owned for good');
        $this->assertSame(PluginInstallStatus::Active, PluginInstall::query()->where('user_id', $pro->id)->sole()->status);
        $this->assertContains('receipts', $this->tiles($pro));
        $this->assertNull(app(StartPluginCheckoutAction::class)->execute($pro, $this->plugin('receipt-scanner')), 'no second page for what is owned');
    }

    public function test_a_bank_debit_owns_it_once_it_clears(): void
    {
        $pro = $this->pro();
        $session = ['id' => 'cs_pi_ach', 'mode' => 'payment', 'payment_intent' => 'pi_ach', 'customer' => 'cus_pro',
            'metadata' => ['user_id' => (string) $pro->id, 'feature' => 'plugin.receipt-scanner']];

        $this->deliver('evt_ach_1', 'checkout.session.completed', [...$session, 'payment_status' => 'unpaid']);
        $this->assertFalse(app(EntitlementResolverContract::class)->has($pro, 'plugin.receipt-scanner'), 'not paid yet');

        $this->deliver('evt_ach_2', 'checkout.session.async_payment_succeeded', [...$session, 'payment_status' => 'paid']);
        $this->assertTrue(app(EntitlementResolverContract::class)->has($pro->refresh(), 'plugin.receipt-scanner'));
    }

    public function test_its_ai_is_sold_by_the_month_only_to_who_owns_it(): void
    {
        $pro = $this->pro();
        $this->assertNull(app(StartPluginCheckoutAction::class)->execute($pro, $this->plugin('receipt-scanner'), StartPluginCheckoutAction::AI));
        $this->assertFalse(app(EntitlementResolverContract::class)->has($pro, 'receipt.parse'));

        $this->paid($pro, 'pi_receipts');
        $this->assertFalse(app(EntitlementResolverContract::class)->has($pro, 'receipt.parse'), 'the purchase alone does not pay for the AI');
        $this->assertNotNull(app(StartPluginCheckoutAction::class)->execute($pro, $this->plugin('receipt-scanner'), StartPluginCheckoutAction::AI));
        $this->assertSame('price_receipts_ai', array_values(array_filter($this->stripe->calls, static fn (array $call): bool => $call[0] === 'pluginCheckout'))[0][2]);

        $this->stripe->subscriptions['sub_ai'] = [
            'id' => 'sub_ai', 'status' => 'active', 'metadata' => ['user_id' => (string) $pro->id],
            'items' => ['data' => [['price' => ['id' => 'price_receipts_ai'], 'current_period_end' => now()->addMonth()->getTimestamp()]]],
        ];
        $this->deliver('evt_ai', 'customer.subscription.created', ['id' => 'sub_ai']);

        $this->assertTrue(app(EntitlementResolverContract::class)->has($pro, 'receipt.parse'));
        $this->assertTrue($this->card($pro, 'receipt-scanner')['ai_entitled']);
    }

    public function test_a_full_refund_takes_it_back_and_off_the_home(): void
    {
        $pro = $this->pro();
        $this->paid($pro, 'pi_refunded');

        $this->deliver('evt_refund', 'charge.refunded', ['id' => 'ch_1', 'payment_intent' => 'pi_refunded', 'amount' => 199, 'amount_refunded' => 199]);

        $this->assertFalse(app(EntitlementResolverContract::class)->has($pro->refresh(), 'plugin.receipt-scanner'));
        $this->assertSame(PluginInstallStatus::Removed, PluginInstall::query()->where('user_id', $pro->id)->sole()->status);
        $this->assertNotContains('receipts', $this->tiles($pro));
    }

    public function test_a_partial_refund_keeps_it(): void
    {
        $pro = $this->pro();
        $this->paid($pro, 'pi_partial');

        $this->deliver('evt_partial', 'charge.refunded', ['id' => 'ch_2', 'payment_intent' => 'pi_partial', 'amount' => 199, 'amount_refunded' => 100]);

        $this->assertTrue(app(EntitlementResolverContract::class)->has($pro->refresh(), 'plugin.receipt-scanner'));
    }

    public function test_the_plan_still_includes_a_tool_whose_work_is_its_ai(): void
    {
        $pro = $this->pro();
        app(EntitlementWriter::class)->grant($pro, 'bundle.productivity', EntitlementSource::Admin, 'test', null);

        $this->assertTrue($this->card($pro, 'receipt-scanner')['included']);
        $this->assertTrue($this->card($pro, 'mileage-log')['included']);
        $this->assertNull(app(StartPluginCheckoutAction::class)->execute($pro, $this->plugin('receipt-scanner')), 'a plan holder is not sold what the plan gives');
    }

    public function test_the_everyday_tools_are_free_to_add(): void
    {
        foreach (['customers', 'quotes', 'invoices', 'schedule', 'review-requests', 'before-and-after'] as $slug) {
            $this->assertSame('free', $this->plugin($slug)->pricing_model->value, $slug);
        }
    }

    public function test_a_developer_can_sell_once_with_ai_by_the_month(): void
    {
        $manifest = static fn (array $pricing): array => [
            'handle' => 'gate-codes', 'version' => '1.0.0', 'platform' => 'pro_app', 'activation_kind' => 'feature',
            'feature_keys' => ['gate.codes'], 'pricing' => $pricing, 'publisher' => 'Ari',
        ];

        $this->assertSame([], PluginManifestValidator::errors($manifest(['model' => 'one_time', 'one_time_price_cents' => 299, 'ai_monthly_price_cents' => 199, 'ai_feature_keys' => ['gate.codes_ai'], 'currency' => 'USD'])));
        $this->assertContains('pricing is not valid.', PluginManifestValidator::errors($manifest(['model' => 'monthly', 'ai_feature_keys' => ['gate.codes_ai']])));
    }

    private function pro(): User
    {
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        BillingCustomer::forUser($pro)->forceFill(['stripe_customer_id' => 'cus_pro'])->save();

        return $pro;
    }

    private function plugin(string $slug): Plugin
    {
        return Plugin::query()->where('slug', $slug)->sole();
    }

    /** @return array<string, mixed> */
    private function card(User $pro, string $slug): array
    {
        $cards = collect($this->actingAs($pro)->getJson('/api/app/plugins', ['X-App-Version' => '1.7.0'])->assertOk()->json('data'));

        return (array) $cards->firstWhere('slug', $slug);
    }

    /** @return list<string> */
    private function tiles(User $pro): array
    {
        return (array) $this->actingAs($pro)->getJson('/api/app/capabilities', ['X-App-Version' => '1.7.0'])->assertOk()->json('data.config')['dashboard.tiles'];
    }

    /** Stripe reports the Checkout of the receipt scanner paid. */
    private function paid(User $pro, string $payment): void
    {
        $this->deliver('evt_'.$payment, 'checkout.session.completed', [
            'id' => 'cs_'.$payment, 'mode' => 'payment', 'payment_status' => 'paid', 'payment_intent' => $payment, 'customer' => 'cus_pro',
            'metadata' => ['user_id' => (string) $pro->id, 'feature' => 'plugin.receipt-scanner'],
        ]);
    }

    /** @param array<string, mixed> $object */
    private function deliver(string $id, string $type, array $object): void
    {
        $this->stripe->events[$id] = ['id' => $id, 'type' => $type, 'data' => ['object' => $object]];
        StripeEvent::query()->firstOrCreate(['source' => 'billing', 'id' => $id], ['type' => $type, 'received_at' => now()]);
        dispatch_sync(new ProcessStripeBillingEventJob($id));
    }
}
