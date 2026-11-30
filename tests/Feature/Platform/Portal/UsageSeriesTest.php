<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiTenant;
use App\Services\Platform\UsageSeries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Calls are added up by day, route and key in one environment; the portal reads them as JSON or CSV for up to 90 days. */
final class UsageSeriesTest extends TestCase
{
    use PlatformHelpers;
    use PortalHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        $this->travelTo(Date::parse('2026-10-10 12:00', 'UTC'));
    }

    public function test_calls_add_up_by_day_route_and_key_within_one_environment(): void
    {
        $tenant = $this->tenant();
        [$a] = $this->key($tenant);
        [$b] = $this->key($tenant);
        [$test] = $this->key($tenant, ApiKeyEnvironment::Test);
        $this->recordCall($tenant, $a->id, 'live', '2026-10-09 10:00', 'v1/estimates', 200, 10);
        $this->recordCall($tenant, $a->id, 'live', '2026-10-09 18:00', 'v1/estimates', 422, 0);
        $this->recordCall($tenant, $b->id, 'live', '2026-10-09 11:00', 'v1/estimates', 200, 25);
        $this->recordCall($tenant, $a->id, 'live', '2026-10-10 09:00', 'v1/me', 200, 0);
        $this->recordCall($tenant, $test->id, 'test', '2026-10-10 09:00', 'v1/estimates', 200, 0);
        $this->recordCall($this->tenant(), $a->id, 'live', '2026-10-09 10:00', 'v1/estimates', 200, 10);

        $rows = resolve(UsageSeries::class)->daily($tenant, 'live', Date::parse('2026-10-01'), Date::parse('2026-10-10'));

        $this->assertSame([
            ['day' => '2026-10-09', 'route' => '/v1/estimates', 'key' => $a->public_id, 'key_name' => 'Test key', 'requests' => 2, 'errors' => 1, 'credits' => 10],
            ['day' => '2026-10-09', 'route' => '/v1/estimates', 'key' => $b->public_id, 'key_name' => 'Test key', 'requests' => 1, 'errors' => 0, 'credits' => 25],
            ['day' => '2026-10-10', 'route' => '/v1/me', 'key' => $a->public_id, 'key_name' => 'Test key', 'requests' => 1, 'errors' => 0, 'credits' => 0],
        ], collect($rows)->sortBy(fn (array $r): string => $r['day'].$r['route'].$r['credits'])->values()->all());
    }

    public function test_the_portal_answers_json_and_csv_and_refuses_more_than_90_days(): void
    {
        $tenant = $this->tenant();
        [$key] = $this->key($tenant);
        $this->recordCall($tenant, $key->id, 'live', '2026-10-09 10:00', 'v1/estimates', 200, 10);
        $this->asOwner($tenant);

        $this->portal('GET', '/portal/api/developer/usage?environment=live&from=2026-10-01&to=2026-10-10')->assertOk()
            ->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.credits', 10);
        $csv = $this->get($this->portalUrl('/portal/api/developer/usage/export?environment=live&from=2026-10-01&to=2026-10-10'))->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=usage-live-2026-10-01-2026-10-10.csv')->streamedContent();
        $this->assertSame("day,route,key,key_name,requests,errors,credits\n2026-10-09,/v1/estimates,{$key->public_id},\"Test key\",1,0,10\n", $csv);
        $this->portal('GET', '/portal/api/developer/usage?environment=live&from=2026-06-01&to=2026-10-10')->assertStatus(422)
            ->assertJsonPath('errors.to.0', 'Choose a range of 90 days or fewer.');
        $this->portal('GET', '/portal/api/developer/usage?environment=live&from=2026-10-10&to=2026-10-01')->assertStatus(422);
    }

    private function recordCall(ApiTenant $tenant, int $keyId, string $env, string $at, string $route, int $status, int $credits): void
    {
        ApiRequest::query()->create([
            'public_id' => 'req_'.Str::ulid(), 'api_tenant_id' => $tenant->id, 'api_key_id' => $keyId, 'environment' => $env, 'method' => 'POST',
            'route' => $route, 'api_version' => '2026-10-05', 'status_code' => $status, 'credits_charged' => $credits, 'latency_ms' => 100, 'occurred_at' => Date::parse($at),
        ]);
    }
}
