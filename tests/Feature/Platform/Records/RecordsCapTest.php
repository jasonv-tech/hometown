<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Records;

use App\Enums\Platform\ApiKeyEnvironment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Customers and records share one cap per tenant and environment; a row past it is refused, a change to a kept one is not. */
final class RecordsCapTest extends TestCase
{
    use PlatformHelpers;
    use RecordsHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        config(['platform.limits.records_cap' => 3]);
    }

    public function test_the_row_past_the_cap_is_refused_whichever_table_it_goes_to(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        $this->createCustomer($secret, 'crm-1')->assertCreated();
        $this->putRecord($secret, 'jobs', 'a', [], 1)->assertCreated();
        $this->putRecord($secret, 'jobs', 'b', [], 1)->assertCreated();

        $this->putRecord($secret, 'jobs', 'c', [], 1)->assertStatus(422)->assertJsonPath('code', 'records_cap_reached')
            ->assertJsonPath('detail', fn (string $detail): bool => str_contains($detail, '3 customers and records'));
        $this->createCustomer($secret, 'crm-2')->assertStatus(422)->assertJsonPath('code', 'records_cap_reached');
        $this->assertSame(3, $tenant->recordsStored('live'));
    }

    public function test_at_the_cap_a_kept_row_still_changes_and_a_deleted_one_frees_room(): void
    {
        [, $secret] = $this->recordsTenant();
        $customer = $this->createCustomer($secret, 'crm-1')->json('id');
        $this->assertIsString($customer);
        $this->putRecord($secret, 'jobs', 'a', [], 1)->assertCreated();
        $this->putRecord($secret, 'jobs', 'b', [], 1)->assertCreated();

        $this->putRecord($secret, 'jobs', 'a', ['v' => 2], 2)->assertOk();
        $this->api('PATCH', "customers/{$customer}", $secret, ['name' => 'Dana'])->assertOk();
        $this->api('DELETE', 'records/jobs/b', $secret)->assertNoContent();
        $this->putRecord($secret, 'jobs', 'c', [], 1)->assertCreated();
    }

    public function test_each_environment_has_its_own_room(): void
    {
        [$tenant, $live] = $this->recordsTenant();
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        foreach (['a', 'b', 'c'] as $id) {
            $this->putRecord($live, 'jobs', $id, [], 1)->assertCreated();
        }

        $this->putRecord($test, 'jobs', 'a', [], 1)->assertCreated();
        $this->assertTrue($tenant->hasRoomForRecords('test', 2));
        $this->assertFalse($tenant->hasRoomForRecords('test', 3));
    }
}
