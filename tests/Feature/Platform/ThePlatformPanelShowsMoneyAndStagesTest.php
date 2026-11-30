<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\AiUsageEvent;
use App\Models\Payment;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use App\Support\LaravelClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use OTPHP\TOTP;
use Override;
use Tests\TestCase;

/** The team's Estimate API panel: what an account paid and cost, live and test apart, how far it has come, and why credits were given. */
final class ThePlatformPanelShowsMoneyAndStagesTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    private User $admin;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        config(['auth.two_factor.enforce' => true]);
        $this->admin = User::factory()->create(['role' => 'super_admin']);
        $setup = resolve(TwoFactorService::class)->begin($this->admin);
        resolve(TwoFactorService::class)->confirm($this->admin->refresh(), TOTP::createFromSecret($setup['secret'], new LaravelClock)->now());
    }

    public function test_each_account_shows_its_revenue_its_model_cost_and_its_stage(): void
    {
        $paying = $this->tenant(['name' => 'Gulf Estimates']);
        $this->key($paying);
        $this->calledAt($paying, 'live', 'req_live', 2_000_000);
        $this->calledAt($paying, 'test', 'req_test', 500_000);
        $customer = BillingCustomer::forTenant($paying);
        Payment::query()->forceCreate(['billing_customer_id' => $customer->id, 'provider' => 'stripe', 'provider_payment_id' => 'in_1', 'amount_cents' => 9000, 'currency' => 'USD', 'status' => 'succeeded', 'payment_type' => 'credit_topup', 'processed_at' => now()]);
        $testing = $this->tenant(['name' => 'Bayou Roofs']);
        $this->key($testing, ApiKeyEnvironment::Test);
        $this->calledAt($testing, 'test', 'req_other', 0);

        $this->actingAs($this->admin->refresh())->get('/dashboard/v2/platform?days=7')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('platform/index', false)
            ->where('days', 7)
            ->where('tenants.1.name', 'Gulf Estimates')
            ->where('tenants.1.stage', 'paying')
            ->where('tenants.1.revenue', ['USD' => 9000])
            ->where('tenants.1.cost_live_micro', 2_000_000)
            ->where('tenants.1.cost_test_micro', 500_000)
            ->where('tenants.0.stage', 'testing')
            ->where('totals.stages', ['paying' => 1, 'testing' => 1])
            ->where('totals.revenue', ['USD' => 9000]));
        $this->get('/dashboard/v2/platform?days=999')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('days', 30));
    }

    public function test_credits_are_given_only_with_a_reason_that_the_history_keeps(): void
    {
        $tenant = $this->tenant(['name' => 'Gulf Estimates']);
        $this->actingAs($this->admin->refresh());

        $this->post("/dashboard/v2/platform/tenants/{$tenant->id}/grant", ['credits' => 500])->assertSessionHasErrors('note');
        $this->post("/dashboard/v2/platform/tenants/{$tenant->id}/grant", ['credits' => 500, 'note' => 'Beta allowance', 'expires_in_days' => 90])->assertSessionHasNoErrors();

        $this->assertSame(500, $tenant->creditBalance());
        $this->get('/dashboard/v2/platform')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('grants.0.credits', 500)->where('grants.0.note', 'Beta allowance')->where('grants.0.tenant', 'Gulf Estimates')
            ->where('tenants.0.credits_given', 500)->where('creditCents', 1));
    }

    private function calledAt(ApiTenant $tenant, string $environment, string $id, int $micro): void
    {
        ApiRequest::query()->withoutGlobalScopes()->create([
            'public_id' => $id, 'api_tenant_id' => $tenant->id, 'environment' => $environment, 'method' => 'POST', 'route' => 'v1/estimates', 'api_version' => '2026-10-05',
            'status_code' => 200, 'credits_charged' => $environment === 'live' ? 10 : 0, 'latency_ms' => 1200, 'occurred_at' => now(),
        ]);
        AiUsageEvent::query()->create([
            'occurred_at' => now(), 'purpose' => 'api_estimate', 'provider' => 'openai', 'model' => 'gpt-6-sol', 'prompt_tokens' => 100,
            'cached_tokens' => 0, 'completion_tokens' => 10, 'cost_micro_usd' => $micro, 'success' => true, 'api_tenant_id' => $tenant->id,
            'trace_id' => $id, 'request_hash' => Str::random(16),
        ]);
    }
}
