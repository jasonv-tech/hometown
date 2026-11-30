<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Records;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Http\Middleware\RequireConfirmedPassword;
use App\Models\Platform\ApiTenantCustomer;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\ApiTenantRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** The owner's full copy and full erasure: both behind the password, both logged, and neither reaches another tenant. */
final class RecordsExportTest extends TestCase
{
    use PlatformHelpers;
    use RecordsHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_the_export_holds_both_environments_with_phone_and_email_in_clear(): void
    {
        [$tenant, $live] = $this->recordsTenant();
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        $this->createCustomer($live, 'crm-1', ['phone' => '+16015550123', 'email' => 'dana@example.com'])->assertCreated();
        $this->putRecord($test, 'jobs', 'job-1', ['title' => 'Fence'], 1)->assertCreated();
        [, $other] = $this->recordsTenant();
        $this->createCustomer($other, 'not-mine')->assertCreated();
        $this->actingAs($this->ownerOf($tenant));

        $this->get($this->portal('records/export'))->assertStatus(423);
        $this->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);
        $response = $this->get($this->portal('records/export'))->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="records-'.$tenant->slug.'.json"');

        $body = $this->arr(json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR));
        $this->assertSame(['crm-1'], array_column($this->arr($body['customers'] ?? null), 'external_id'));
        $this->assertSame('+16015550123', data_get($body, 'customers.0.phone'));
        $this->assertSame('dana@example.com', data_get($body, 'customers.0.email'));
        $this->assertSame('Fence', data_get($body, 'records.0.payload.title'));
        $this->assertSame(['live', 'test'], [data_get($body, 'customers.0.environment'), data_get($body, 'records.0.environment')]);
        $this->assertTrue(ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'records_exported')->whereNotNull('actor_user_id')->exists());
    }

    public function test_erasing_everything_asks_for_the_password_and_the_account_name(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        $this->createCustomer($secret)->assertCreated();
        $this->putRecord($secret, 'jobs', 'job-1', [], 1)->assertCreated();
        [, $other] = $this->recordsTenant();
        $this->createCustomer($other, 'not-mine')->assertCreated();
        $this->actingAs($this->ownerOf($tenant));

        $this->deleteJson($this->portal('records'), ['confirm' => $tenant->name])->assertStatus(423);
        $this->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);
        $this->deleteJson($this->portal('records'), ['confirm' => 'gulf'])->assertStatus(422)->assertJsonValidationErrors('confirm');
        $this->deleteJson($this->portal('records'), ['confirm' => $tenant->name])->assertOk()
            ->assertJsonPath('deleted.customers', 1)->assertJsonPath('deleted.records', 1);

        $this->assertSame(0, ApiTenantCustomer::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->count());
        $this->assertSame(0, ApiTenantRecord::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->count());
        $this->assertSame(1, ApiTenantCustomer::query()->withoutGlobalScopes()->count());
        $this->assertTrue(ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'records_deleted')->exists());
    }

    public function test_the_portal_shows_the_counts_only_with_the_add_on(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        $this->createCustomer($secret)->assertCreated();
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_stored', 'details' => ['day' => '2026-10-09', 'count' => 1, 'period_max' => 4]]);
        $without = $this->tenant();

        $this->actingAs($this->ownerOf($tenant))->get(rtrim($this->str(config('app.url')), '/').'/portal/developer/retention')->assertOk()
            ->assertViewHas('props', fn (array $props): bool => ($props['records'] ?? null) === ['live' => 1, 'test' => 0, 'cap' => 50000, 'reported' => ['day' => '2026-10-09', 'count' => 1, 'period_max' => 4]]);
        $this->actingAs($this->ownerOf($without))->get(rtrim($this->str(config('app.url')), '/').'/portal/developer/retention')->assertOk()
            ->assertViewHas('props', fn (array $props): bool => array_key_exists('records', $props) && $props['records'] === null);
    }

    public function test_someone_without_an_api_account_gets_nothing(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        $this->createCustomer($secret)->assertCreated();
        $this->actingAs(User::factory()->create())->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);

        $this->get($this->portal('records/export'))->assertNotFound();
        $this->deleteJson($this->portal('records'), ['confirm' => $tenant->name])->assertNotFound();
        $this->assertSame(1, ApiTenantCustomer::query()->withoutGlobalScopes()->count());
    }

    /** A portal call on the app's own host: after an API call the test client would stay on the API's. */
    private function portal(string $path): string
    {
        return rtrim($this->str(config('app.url')), '/').'/portal/api/developer/'.$path;
    }
}
