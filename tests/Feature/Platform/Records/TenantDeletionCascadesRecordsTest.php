<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Records;

use App\Models\Platform\ApiTenantCustomer;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\ApiTenantRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** A deleted tenant leaves no customer or record behind, and data of an add-on turned off goes after the grace period. */
final class TenantDeletionCascadesRecordsTest extends TestCase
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

    public function test_deleting_the_tenant_leaves_zero_rows(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        $this->createCustomer($secret)->assertCreated();
        $this->putRecord($secret, 'jobs', 'job-1', [], 1)->assertCreated();
        [, $other] = $this->recordsTenant();
        $this->createCustomer($other, 'keep')->assertCreated();

        $tenant->delete();

        $this->assertSame(0, ApiTenantCustomer::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->count());
        $this->assertSame(0, ApiTenantRecord::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->count());
        $this->assertSame(1, ApiTenantCustomer::query()->withoutGlobalScopes()->count());
    }

    public function test_the_database_cascades_when_the_row_itself_goes(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        $this->createCustomer($secret)->assertCreated();
        $this->putRecord($secret, 'jobs', 'job-1', [], 1)->assertCreated();

        ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->delete();
        $tenant->keys()->delete();
        DB::table('api_tenants')->where('id', $tenant->id)->delete();

        $this->assertDatabaseCount('api_tenant_customers', 0);
        $this->assertDatabaseCount('api_tenant_records', 0);
    }

    public function test_data_of_an_add_on_off_past_the_grace_period_is_purged(): void
    {
        [$gone, $goneKey] = $this->recordsTenant();
        [$recent, $recentKey] = $this->recordsTenant();
        [$active, $activeKey] = $this->recordsTenant();
        foreach ([$goneKey, $recentKey, $activeKey] as $secret) {
            $this->putRecord($secret, 'jobs', 'job-1', [], 1)->assertCreated();
        }

        $this->travel(-31)->days();
        $this->command('platform:tenant', ['action' => 'records', 'slug' => $gone->slug, '--off' => true])->assertSuccessful();
        $this->travelBack();
        $this->command('platform:tenant', ['action' => 'records', 'slug' => $recent->slug, '--off' => true])->assertSuccessful();

        $this->command('platform:purge-records')->assertSuccessful()->expectsOutput('Erased the Records data of 1 tenants.');

        $this->assertSame(0, ApiTenantRecord::query()->withoutGlobalScopes()->where('api_tenant_id', $gone->id)->count());
        $this->assertSame(1, ApiTenantRecord::query()->withoutGlobalScopes()->where('api_tenant_id', $recent->id)->count());
        $this->assertSame(1, ApiTenantRecord::query()->withoutGlobalScopes()->where('api_tenant_id', $active->id)->count());
    }
}
