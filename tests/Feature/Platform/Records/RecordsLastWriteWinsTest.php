<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Records;

use App\Enums\Platform\ApiKeyEnvironment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** /v1/records: a write carries the tenant's clock, and an older write never replaces a newer one. */
final class RecordsLastWriteWinsTest extends TestCase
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

    public function test_the_first_write_creates_and_a_newer_one_replaces(): void
    {
        [, $secret] = $this->recordsTenant();

        $this->putRecord($secret, 'jobs', 'job-1', ['title' => 'Fence'], 1000)->assertCreated()
            ->assertJsonPath('id', 'job-1')->assertJsonPath('collection', 'jobs')->assertJsonPath('updated_at_ms', 1000);
        $this->putRecord($secret, 'jobs', 'job-1', ['title' => 'Fence and gate'], 2000)->assertOk()
            ->assertJsonPath('payload.title', 'Fence and gate')->assertJsonPath('updated_at_ms', 2000);
        $this->api('GET', 'records/jobs/job-1', $secret)->assertOk()->assertJsonPath('payload.title', 'Fence and gate');
        $this->assertStringContainsString('"payload":{}', (string) $this->putRecord($secret, 'jobs', 'empty', [], 1)->assertCreated()->getContent());
        $this->assertStringContainsString('"payload":{}', (string) $this->api('GET', 'records/jobs/empty', $secret)->getContent());
    }

    public function test_an_older_write_answers_with_the_newer_record_untouched(): void
    {
        [, $secret] = $this->recordsTenant();
        $this->putRecord($secret, 'jobs', 'job-1', ['title' => 'Newer'], 2000)->assertCreated();

        $this->putRecord($secret, 'jobs', 'job-1', ['title' => 'Older'], 1000)->assertOk()
            ->assertJsonPath('payload.title', 'Newer')->assertJsonPath('updated_at_ms', 2000);
    }

    public function test_a_write_with_the_same_clock_replaces(): void
    {
        [, $secret] = $this->recordsTenant();
        $this->putRecord($secret, 'jobs', 'job-1', ['v' => 1], 1000)->assertCreated();

        $this->putRecord($secret, 'jobs', 'job-1', ['v' => 2], 1000)->assertOk()->assertJsonPath('payload.v', 2);
    }

    public function test_the_list_pages_by_external_id_within_one_collection_and_environment(): void
    {
        [$tenant, $secret] = $this->recordsTenant();
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        foreach (['c', 'a', 'b'] as $id) {
            $this->putRecord($secret, 'jobs', $id, [], 1)->assertCreated();
        }

        $this->putRecord($secret, 'notes', 'z', [], 1)->assertCreated();
        $this->putRecord($test, 'jobs', 'test-only', [], 1)->assertCreated();

        $this->api('GET', 'records/jobs?limit=2', $secret)->assertOk()
            ->assertJsonPath('data.0.id', 'a')->assertJsonPath('data.1.id', 'b')->assertJsonPath('has_more', true);
        $this->api('GET', 'records/jobs?limit=2&starting_after=b', $secret)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 'c')->assertJsonPath('has_more', false);
        $this->api('GET', 'records/jobs', $test)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 'test-only');
        $this->api('GET', 'records/jobs/test-only', $secret)->assertNotFound();
    }

    public function test_a_record_is_deleted_for_good(): void
    {
        [, $secret] = $this->recordsTenant();
        $this->putRecord($secret, 'jobs', 'job-1', [], 1)->assertCreated();

        $this->api('DELETE', 'records/jobs/job-1', $secret)->assertNoContent();
        $this->api('GET', 'records/jobs/job-1', $secret)->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->api('DELETE', 'records/jobs/job-1', $secret)->assertNotFound();
        $this->assertDatabaseCount('api_tenant_records', 0);
    }

    public function test_names_payload_and_clock_are_checked(): void
    {
        [, $secret] = $this->recordsTenant();

        $this->putRecord($secret, 'Jobs', 'a', [], 1)->assertStatus(400)->assertJsonPath('param', 'collection');
        $this->putRecord($secret, '1jobs', 'a', [], 1)->assertStatus(400)->assertJsonPath('param', 'collection');
        $this->putRecord($secret, 'jobs', str_repeat('a', 121), [], 1)->assertStatus(400)->assertJsonPath('param', 'id');
        $this->putRecord($secret, 'jobs', 'a', [], -1)->assertStatus(422)->assertJsonPath('param', 'updated_at_ms');
        $this->api('PUT', 'records/jobs/a', $secret, ['payload' => 'text', 'updated_at_ms' => 1])->assertStatus(422)->assertJsonPath('param', 'payload');
        $this->api('PUT', 'records/jobs/a', $secret, ['payload' => ['a', 'b'], 'updated_at_ms' => 1])->assertStatus(422)->assertJsonPath('param', 'payload');
        $this->api('PUT', 'records/jobs/a', $secret, ['payload' => [], 'updated_at_ms' => 1, 'ttl' => 5])->assertStatus(400)->assertJsonPath('param', 'ttl');
        $this->putRecord($secret, 'jobs', 'a', ['blob' => str_repeat('x', 64 * 1024)], 1)->assertStatus(413)->assertJsonPath('code', 'payload_too_large');
        $this->assertDatabaseCount('api_tenant_records', 0);
    }
}
