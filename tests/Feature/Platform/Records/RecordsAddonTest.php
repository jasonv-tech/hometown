<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Records;

use App\Enums\Platform\ApiKeyScope;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Without the add-on every Records route answers 403 and names it; turned on, full keys gain the scopes; turned off, the data stays. */
final class RecordsAddonTest extends TestCase
{
    use PlatformHelpers;
    use RecordsHelpers;
    use RefreshDatabase;

    private const array ROUTES = [
        ['GET', 'customers'], ['POST', 'customers'], ['GET', 'customers/cus_1'], ['PATCH', 'customers/cus_1'],
        ['DELETE', 'customers/cus_1'], ['GET', 'customers/cus_1/estimates'], ['GET', 'records/jobs'],
        ['GET', 'records/jobs/a'], ['PUT', 'records/jobs/a'], ['DELETE', 'records/jobs/a'],
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_without_the_add_on_every_route_answers_403_and_names_it(): void
    {
        [, $secret] = $this->key($this->tenant());

        foreach (self::ROUTES as [$method, $path]) {
            $this->api($method, $path, $secret, ['external_id' => 'a'])->assertForbidden()
                ->assertJsonPath('code', 'scope_missing')
                ->assertJsonPath('detail', fn (string $detail): bool => str_contains($detail, 'Records add-on'));
        }
    }

    public function test_with_the_add_on_a_customer_and_a_record_are_created(): void
    {
        [, $secret] = $this->recordsTenant();

        $this->createCustomer($secret)->assertCreated()->assertJsonPath('object', 'customer');
        $this->putRecord($secret, 'jobs', 'job-1', ['title' => 'Fence'], 1)->assertCreated()->assertJsonPath('object', 'record');
    }

    public function test_turning_it_on_grants_the_scopes_to_full_keys_only(): void
    {
        $tenant = $this->tenant();
        [$full] = $this->key($tenant, scopes: ApiKeyScope::withoutRecords());
        [$narrow] = $this->key($tenant, scopes: ['estimates:read']);

        $this->command('platform:tenant', ['action' => 'records', 'slug' => $tenant->slug])->assertSuccessful();

        $this->assertTrue($tenant->refresh()->records_addon);
        $this->assertEqualsCanonicalizing(ApiKeyScope::values(), $full->refresh()->scopes);
        $this->assertSame(['estimates:read'], $narrow->refresh()->scopes);
        $this->assertSame(ApiKeyScope::values(), $tenant->grantableScopes());
        $this->assertTrue(ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'records_addon_on')->exists());
    }

    public function test_turning_it_off_refuses_at_once_and_keeps_the_data(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        $id = $this->str($this->createCustomer($secret)->json('id'));

        $this->command('platform:tenant', ['action' => 'records', 'slug' => $tenant->slug, '--off' => true])->assertSuccessful();

        $this->api('GET', "customers/{$id}", $secret)->assertForbidden()->assertJsonPath('code', 'scope_missing');
        $this->assertSame(ApiKeyScope::withoutRecords(), $tenant->refresh()->grantableScopes());
        $this->assertDatabaseHas('api_tenant_customers', ['public_id' => $id]);
    }

    public function test_a_key_without_the_scope_is_refused_even_with_the_add_on(): void
    {
        [$tenant] = $this->recordsTenant();
        [, $reader] = $this->key($tenant, scopes: ['records:read']);

        $this->api('GET', 'records/jobs', $reader)->assertOk();
        $this->putRecord($reader, 'jobs', 'a', [], 1)->assertForbidden()->assertJsonPath('code', 'scope_missing');
        $this->createCustomer($reader)->assertForbidden();
    }
}
