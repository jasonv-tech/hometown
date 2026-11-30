<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Records;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiTenantCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Override;
use stdClass;
use Tests\Feature\Platform\Async\AsyncHelpers;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** /v1/customers: create, read, change, list and delete a tenant's end customers, phone and email kept encrypted. */
final class CustomersCrudTest extends TestCase
{
    use AsyncHelpers;
    use PlatformHelpers;
    use RecordsHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        $this->estimator();
    }

    public function test_a_customer_is_created_read_changed_and_deleted(): void
    {
        [, $secret] = $this->recordsTenant();
        $fields = ['name' => 'Dana Reyes', 'phone' => '+16015550123', 'email' => 'Dana@Example.com', 'region_code' => 'US-MS',
            'address' => ['line1' => '12 Oak St', 'city' => 'Jackson'], 'metadata' => ['crm' => 'hubspot']];

        $created = $this->createCustomer($secret, 'crm-1', $fields)->assertCreated()
            ->assertJsonPath('external_id', 'crm-1')->assertJsonPath('phone', '+16015550123')
            ->assertJsonPath('region', 'US-MS')->assertJsonPath('estimates_count', 0);
        $id = $this->str($created->json('id'));
        $this->assertStringStartsWith('cus_', $id);

        $this->api('GET', "customers/{$id}", $secret)->assertOk()->assertJsonPath('email', 'Dana@Example.com')->assertJsonPath('address.city', 'Jackson');
        $this->api('PATCH', "customers/{$id}", $secret, ['name' => 'Dana R.', 'phone' => null])->assertOk()
            ->assertJsonPath('name', 'Dana R.')->assertJsonPath('phone', null)->assertJsonPath('email', 'Dana@Example.com');
        $this->api('DELETE', "customers/{$id}", $secret)->assertNoContent();
        $this->api('GET', "customers/{$id}", $secret)->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->assertDatabaseMissing('api_tenant_customers', ['public_id' => $id]);
    }

    public function test_phone_and_email_are_encrypted_at_rest_and_the_email_is_found_by_hash(): void
    {
        [, $secret] = $this->recordsTenant();
        $this->createCustomer($secret, 'crm-1', ['phone' => '+16015550123', 'email' => 'Dana@Example.com'])->assertCreated();

        $row = DB::table('api_tenant_customers')->first();
        $this->assertInstanceOf(stdClass::class, $row);
        $this->assertStringNotContainsString('5550123', $this->str($row->phone));
        $this->assertStringNotContainsString('Example', $this->str($row->email));
        $this->assertSame(hash('sha256', 'dana@example.com'), $row->email_hash);
        $this->assertSame(1, ApiTenantCustomer::query()->withoutGlobalScopes()->where('email_hash', ApiTenantCustomer::hashEmail(' DANA@example.com '))->count());
    }

    public function test_a_repeated_external_id_is_422_on_create_and_on_update(): void
    {
        [, $secret] = $this->recordsTenant();
        $this->createCustomer($secret, 'crm-1')->assertCreated();
        $second = $this->str($this->createCustomer($secret, 'crm-2')->json('id'));

        $this->createCustomer($secret, 'crm-1')->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')->assertJsonPath('param', 'external_id')->assertJsonPath('errors.0.code', 'taken');
        $this->api('PATCH', "customers/{$second}", $secret, ['external_id' => 'crm-1'])->assertStatus(422)->assertJsonPath('param', 'external_id');
    }

    public function test_the_same_external_id_may_live_in_test_and_in_live(): void
    {
        [$tenant, $live] = $this->recordsTenant();
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        $liveId = $this->str($this->createCustomer($live, 'crm-1')->json('id'));

        $this->createCustomer($test, 'crm-1')->assertCreated()->assertJsonPath('external_id', 'crm-1');
        $this->api('GET', "customers/{$liveId}", $test)->assertNotFound();
        $this->api('GET', 'customers', $test)->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_input_is_checked_field_by_field(): void
    {
        [, $secret] = $this->recordsTenant();

        $this->api('POST', 'customers', $secret, ['name' => 'No id'])->assertStatus(422)->assertJsonPath('code', 'validation_failed');
        $this->createCustomer($secret, 'has spaces')->assertStatus(422);
        $this->createCustomer($secret, 'crm-1', ['phone' => '601-555-0123'])->assertStatus(422);
        $this->createCustomer($secret, 'crm-1', ['region_code' => 'XX-NOPE'])->assertStatus(422);
        $this->createCustomer($secret, 'crm-1', ['address' => ['street' => '12 Oak St']])->assertStatus(422);
        $this->createCustomer($secret, 'crm-1', ['tier' => 'gold'])->assertStatus(400)->assertJsonPath('param', 'tier');
        $this->assertSame(0, ApiTenantCustomer::query()->withoutGlobalScopes()->count());
    }

    public function test_the_list_pages_newest_first_and_filters_by_external_id(): void
    {
        [, $secret] = $this->recordsTenant();
        foreach (['crm-1', 'crm-2', 'crm-3'] as $external) {
            $this->createCustomer($secret, $external)->assertCreated();
        }

        $first = $this->api('GET', 'customers?limit=2', $secret)->assertOk()
            ->assertJsonPath('data.0.external_id', 'crm-3')->assertJsonPath('has_more', true)->assertJsonCount(2, 'data');
        $after = $this->str($first->json('data.1.id'));
        $this->api('GET', "customers?limit=2&starting_after={$after}", $secret)->assertOk()
            ->assertJsonPath('data.0.external_id', 'crm-1')->assertJsonPath('has_more', false);
        $this->api('GET', 'customers?external_id=crm-2', $secret)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.external_id', 'crm-2');
    }

    public function test_deleting_a_customer_unlinks_its_estimates_and_keeps_them(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        $this->fund($tenant);
        $customer = $this->str($this->createCustomer($secret)->json('id'));
        $estimate = $this->str($this->estimate($secret, ['customer_id' => $customer])->assertOk()->json('id'));

        $this->api('GET', "customers/{$customer}/estimates", $secret)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $estimate)->assertJsonPath('data.0.customer_id', $customer);
        $this->api('GET', "estimates/{$estimate}", $secret)->assertJsonPath('customer_id', $customer);
        $this->api('GET', "customers/{$customer}", $secret)->assertJsonPath('estimates_count', 1);
        $this->api('DELETE', "customers/{$customer}", $secret)->assertNoContent();

        $this->api('GET', "estimates/{$estimate}", $secret)->assertOk()->assertJsonMissingPath('customer_id');
        $row = ApiEstimate::query()->withoutGlobalScopes()->where('public_id', $estimate)->first();
        $this->assertInstanceOf(ApiEstimate::class, $row);
        $this->assertNull($row->api_tenant_customer_id);
    }

    public function test_an_estimate_takes_only_a_customer_of_its_own_environment_and_a_follow_up_keeps_it(): void
    {
        [$tenant, $live] = $this->recordsTenant();
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        $this->fund($tenant);
        $liveCustomer = $this->str($this->createCustomer($live)->json('id'));

        $this->estimate($test, ['customer_id' => $liveCustomer])->assertStatus(422)->assertJsonPath('param', 'customer_id');
        $this->estimate($live, ['customer_id' => 'cus_'.Str::ulid()])->assertStatus(422)->assertJsonPath('param', 'customer_id');

        $parent = $this->str($this->estimate($live, ['customer_id' => $liveCustomer])->assertOk()->json('id'));
        $this->api('POST', "estimates/{$parent}/follow-up", $live, ['input' => ['messages' => [['role' => 'customer', 'content' => 'Make it 120 feet']]]], ['Idempotency-Key' => (string) Str::uuid()])->assertOk();

        $this->api('GET', "customers/{$liveCustomer}/estimates", $live)->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_a_sandbox_estimate_links_to_the_customer_too(): void
    {
        [$tenant] = $this->recordsTenant();
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        $customer = $this->str($this->createCustomer($test)->json('id'));

        $estimate = $this->str($this->estimate($test, ['input' => ['text' => 'sandbox:priced'], 'customer_id' => $customer])->assertOk()->assertJsonPath('customer_id', $customer)->json('id'));

        $this->api('GET', "customers/{$customer}/estimates", $test)->assertOk()->assertJsonPath('data.0.id', $estimate);
        $this->estimate($test, ['input' => ['text' => 'sandbox:priced'], 'customer_id' => 'cus_'.Str::ulid()])->assertStatus(422)->assertJsonPath('param', 'customer_id');
    }

    public function test_without_the_add_on_an_estimate_refuses_a_customer_id(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant);
        [, $secret] = $this->key($tenant);

        $this->estimate($secret, ['customer_id' => 'cus_'.Str::ulid()])->assertStatus(422)->assertJsonPath('param', 'customer_id');
        $this->assertSame([], $this->asked()->asked);
    }
}
