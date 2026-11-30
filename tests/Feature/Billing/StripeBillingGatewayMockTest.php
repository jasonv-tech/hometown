<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Data\Billing\BillingAccount;
use App\Domain\Credits\PricingCatalog;
use App\Services\Billing\StripeBillingGateway;
use App\Services\Billing\StripeCatalogSeeder;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\TestCase;

/**
 * Every call the API's billing makes to Stripe, against stripe-mock, Stripe's own server of its
 * API: a parameter the 2026 API refuses fails here before it reaches a sandbox.
 */
final class StripeBillingGatewayMockTest extends TestCase
{
    private const string MOCK = 'http://localhost:12111';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $socket = @fsockopen('localhost', 12111, $errno, $errstr, 0.5);
        if ($socket === false) {
            $this->markTestSkipped('stripe-mock is not running on :12111.');
        }

        fclose($socket);
        config([
            'stripe.platform_secret' => 'sk_test_123', 'stripe.api_base' => self::MOCK, 'stripe.billing.meter_id' => 'mtr_123',
            'stripe.billing.tax_enabled' => true,
        ]);
    }

    public function test_customer_tax_checkout_card_portal_topup_meter_grant_and_summary(): void
    {
        $gateway = new StripeBillingGateway(new PricingCatalog(
            ['credits_2500' => ['credits' => 2500, 'amount_cents' => 2500, 'expires_months' => 12, 'price' => 'price_pack']],
            ['api_business' => ['amount_cents' => 9900, 'included_credits' => 12000, 'price' => 'price_base', 'metered_price' => 'price_metered']],
            ['usd' => 1, 'mxn' => 18],
        ));
        $account = new BillingAccount(7, 'b@example.com', 'US', 'USD', 'Gulf LLC', ['line1' => '1 Beach', 'postal_code' => '39501', 'country' => 'US'], false);

        $customer = $gateway->createCustomer($account);
        $this->assertStringStartsWith('cus_', $customer);
        $gateway->syncTaxProfile($customer, $account);

        $pack = $gateway->checkout($customer, 'credits_2500', 'usd', 'https://example.com/ok', 'https://example.com/no', ['billing_customer_id' => '7']);
        $plan = $gateway->checkout($customer, 'api_business', 'mxn', 'https://example.com/ok', 'https://example.com/no', ['billing_customer_id' => '7']);
        $card = $gateway->setupCard($customer, 'USD', 'https://example.com/ok', 'https://example.com/no');
        foreach ([$pack, $plan, $card] as $session) {
            $this->assertStringStartsWith('cs_', $session['id']);
        }

        $this->assertNotSame('', $gateway->portalUrl($customer, 'https://example.com/billing'));
        $this->assertStringStartsWith('in_', $gateway->chargeTopUp($customer, 'credits_2500', ['billing_customer_id' => '7'], 'auto-topup-7-1760191500'));
        $gateway->sendMeterEvent($customer, 35, 'mb:7:1760191500', Date::now());
        $gateway->sendRecordsStored($customer, 5200, 'rs:7:2026-10-10', Date::now());
        $this->assertNotSame('', $gateway->grantCredits($customer, 1000, 'mxn', 'promotional', Date::now()->addMonth(), 'Free live', 'credit-lot-1'));
        $this->assertGreaterThanOrEqual(0, $gateway->meteredCredits($customer, Date::parse('2026-10-10', 'UTC'), Date::parse('2026-10-11', 'UTC')));
        $gateway->keepCardFrom($customer, $pack['id']);
    }

    public function test_the_catalog_seeder_sends_meters_products_and_prices_stripe_accepts(): void
    {
        $seeder = new StripeCatalogSeeder(StripeCatalogSeeder::client('sk_test_123', self::MOCK), resolve(PricingCatalog::class), 'hometown_credits', 'records.stored');

        $env = $seeder->seed();

        $this->assertSame(['STRIPE_METER_ID', 'STRIPE_RECORDS_METER_ID', 'STRIPE_PRICE_CREDITS_2500', 'STRIPE_PRICE_CREDITS_10000', 'STRIPE_PRICE_CREDITS_50000', 'STRIPE_PRICE_API_BUSINESS_BASE', 'STRIPE_PRICE_API_BUSINESS_METERED', 'STRIPE_PRICE_RECORDS_ADDON_BASE', 'STRIPE_PRICE_RECORDS_ADDON_METERED'], array_keys($env));
    }
}
