<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use App\Models\User;
use App\Support\LegalTerms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** platform:tenant, the team's hands on the API: create, fund, key, cap and suspend; a live key needs the terms accepted. */
final class PlatformTenantCommandTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_a_tenant_is_created_funded_keyed_and_suspended(): void
    {
        User::factory()->create(['email' => 'owner@gulf.test']);

        $this->command('platform:tenant create --name="Gulf Estimates" --owner=owner@gulf.test --region=US-MS --activate')->assertSuccessful();
        $tenant = ApiTenant::sole();
        $this->assertSame(['gulf-estimates', 'active', 'USD', 'America/Chicago'], [$tenant->slug, $tenant->status->value, $tenant->currency, $tenant->timezone]);

        $this->command('platform:tenant grant gulf-estimates --credits=5000 --expires=2027-06-30')->assertSuccessful();
        $this->assertSame(5000, $tenant->creditBalance());

        $this->command('platform:tenant key gulf-estimates --environment=live --cidr=203.0.113.0/24')
            ->expectsOutputToContain('Accept the current API Terms')->assertFailed();
        $tenant->forceFill(['terms_version' => LegalTerms::current(), 'terms_accepted_at' => now(), 'dpa_accepted_at' => now()])->save();
        $this->command('platform:tenant key gulf-estimates --environment=live')->assertFailed();
        $this->command('platform:tenant key gulf-estimates --environment=live --cidr=203.0.113.0/24')->assertSuccessful();
        $this->assertSame(['203.0.113.0/24'], ApiKey::sole()->allowed_cidrs);
        $this->assertSame(config('platform.current_version'), $tenant->fresh()?->api_version?->format('Y-m-d'));

        $this->command('platform:tenant suspend gulf-estimates')->assertSuccessful();
        $this->assertSame('suspended', $tenant->refresh()->status->value);
    }

    public function test_the_monthly_cap_and_the_tax_status_are_set_from_the_command(): void
    {
        $tenant = $this->tenant(['slug' => 'gulf-estimates']);

        $this->command('platform:tenant cap gulf-estimates --credits=20000')->assertSuccessful();
        $this->assertSame(20000, $tenant->refresh()->monthly_credit_cap);
        $this->command('platform:tenant cap gulf-estimates --off')->assertSuccessful();
        $this->assertNull($tenant->refresh()->monthly_credit_cap);
        $this->assertSame(2, ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'monthly_cap_changed')->count());

        $this->command('platform:tenant tax gulf-estimates')->assertSuccessful();
        $this->assertSame('exempt', BillingCustomer::forTenant($tenant)->tax_status);
    }
}
