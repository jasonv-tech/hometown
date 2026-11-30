<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiRequestLog;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Override;
use Tests\Feature\Platform\Async\AsyncHelpers;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** The owner sets how long bodies are kept, 0 erasing at once after a second yes, and erases one estimate by id or request_id. */
final class RetentionSettingsTest extends TestCase
{
    use AsyncHelpers;
    use PlatformHelpers;
    use PortalHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        $this->estimator();
    }

    public function test_zero_days_asks_twice_then_erases_the_kept_bodies_at_once(): void
    {
        $tenant = $this->tenant(['retention_days' => 30]);
        [, $secret] = $this->key($tenant);
        $this->api('GET', 'me', $secret)->assertOk();
        $this->assertSame(1, ApiRequestLog::query()->withoutGlobalScopes()->count());
        $this->asOwner($tenant, confirmed: false);

        $this->portal('PATCH', '/portal/api/developer/retention', ['retention_days' => 0])->assertStatus(423);
        $this->asOwner($tenant);
        $this->portal('PATCH', '/portal/api/developer/retention', ['retention_days' => 0])->assertStatus(422)->assertJsonValidationErrors('confirm_zero');
        $this->portal('PATCH', '/portal/api/developer/retention', ['retention_days' => 31])->assertStatus(422)->assertJsonValidationErrors('retention_days');
        $this->portal('PATCH', '/portal/api/developer/retention', ['retention_days' => 0, 'confirm_zero' => true])->assertOk()->assertJsonPath('erased', 1);

        $this->assertSame(0, $tenant->refresh()->retention_days);
        $this->assertSame(0, ApiRequestLog::query()->withoutGlobalScopes()->count());
        $this->assertTrue(ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'retention_changed')->exists());
        $this->portal('PATCH', '/portal/api/developer/retention', ['retention_days' => 7])->assertOk()->assertJsonPath('erased', 0);
    }

    public function test_an_estimate_goes_by_its_id_or_by_its_request_id_with_its_kept_bodies(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant);
        [, $secret] = $this->key($tenant);
        $byId = $this->str($this->estimate($secret)->assertOk()->json('id'));
        $byRequest = $this->str($this->estimate($secret)->assertOk()->json('id'));
        $request = ApiRequest::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
        $this->asOwner($tenant);

        $this->portal('DELETE', "/portal/api/developer/estimates/{$byId}")->assertOk()->assertJsonPath('deleted', 1);
        $this->portal('DELETE', "/portal/api/developer/estimates/{$request->public_id}")->assertOk()->assertJsonPath('deleted', 1);

        $this->assertSame(0, ApiEstimate::query()->withoutGlobalScopes()->withTrashed()->whereIn('public_id', [$byId, $byRequest])->count());
        $this->assertSame(0, ApiRequestLog::query()->withoutGlobalScopes()->whereIn('response_body->id', [$byId, $byRequest])->count());
        $this->portal('DELETE', '/portal/api/developer/estimates/est_'.Str::ulid())->assertNotFound();
    }

    public function test_another_owner_cannot_erase_an_estimate(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant);
        [, $secret] = $this->key($tenant);
        $id = $this->str($this->estimate($secret)->assertOk()->json('id'));

        $this->asOwner($this->tenant())->portal('DELETE', "/portal/api/developer/estimates/{$id}")->assertNotFound();
        $this->assertTrue(ApiEstimate::query()->withoutGlobalScopes()->where('public_id', $id)->exists());
    }
}
