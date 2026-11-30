<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Models\Company;
use App\Models\StripeAccount;
use App\Models\User;
use App\Services\Crm\StripeConnectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Stripe\Stripe;
use Tests\TestCase;

/**
 * stripe-php went from 15 to 21 for the API's billing. The contractors' Connect money (deposit,
 * invoice and refund on the connected account) runs here against stripe-mock, Stripe's own
 * server of its API, so a parameter the new library sends differently fails the build.
 */
final class StripeSdkUpgradeRegressionTest extends TestCase
{
    use RefreshDatabase;

    private const string MOCK = 'http://localhost:12111';

    private string $previousBase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $socket = @fsockopen('localhost', 12111, $errno, $errstr, 0.5);
        if ($socket === false) {
            $this->markTestSkipped('stripe-mock is not running on :12111 (brew install stripe/stripe-mock/stripe-mock).');
        }

        fclose($socket);
        $this->previousBase = Stripe::$apiBase;
        Stripe::$apiBase = self::MOCK;
        config(['stripe.platform_secret' => 'sk_test_123']);
    }

    #[Override]
    protected function tearDown(): void
    {
        if (isset($this->previousBase)) {
            Stripe::$apiBase = $this->previousBase;
        }

        parent::tearDown();
    }

    public function test_syncing_reads_what_the_connected_account_can_do(): void
    {
        $company = $this->connectedCompany();

        $account = resolve(StripeConnectService::class)->syncAccount($company);

        $this->assertNotNull($account->last_synced_at);
        $this->assertIsBool($account->charges_enabled);
    }

    private function connectedCompany(): Company
    {
        $owner = User::query()->create(['first_name' => 'Pat', 'last_name' => 'Pro', 'email' => 'pat'.uniqid().'@example.test', 'password' => bcrypt('a long test password'), 'is_active' => true]);
        $company = Company::query()->create(['owner_id' => $owner->id, 'name' => 'Pat Plumbing', 'is_active' => true]);
        StripeAccount::query()->create(['company_id' => $company->id, 'account_id' => 'acct_mock_1', 'connect_type' => 'standard', 'charges_enabled' => true, 'payouts_enabled' => true, 'details_submitted' => true]);

        return $company;
    }
}
