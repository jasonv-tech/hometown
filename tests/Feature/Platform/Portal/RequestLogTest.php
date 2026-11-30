<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiRequestLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\Async\AsyncHelpers;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** What a call sent and was answered is kept for the tenant's retention, photos only as hash, and only its owner reads it. */
final class RequestLogTest extends TestCase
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

    public function test_a_call_keeps_its_bodies_for_the_retention_and_the_owner_reads_them_with_a_curl(): void
    {
        $tenant = $this->tenant(['retention_days' => 7]);
        $this->fund($tenant);
        [, $secret] = $this->key($tenant);
        $id = $this->str($this->estimate($secret, ['metadata' => ['crm' => 'x1']])->assertOk()->json('id'));
        $row = ApiRequest::query()->withoutGlobalScopes()->latest('id')->firstOrFail();

        $log = ApiRequestLog::query()->withoutGlobalScopes()->where('api_request_id', $row->id)->firstOrFail();
        $this->assertSame('/v1/estimates', $log->path);
        $this->assertSame('x1', data_get($log->request_body, 'metadata.crm'));
        $this->assertSame($id, data_get($log->response_body, 'id'));
        $this->assertEqualsWithDelta(now()->addDays(7)->getTimestamp(), $log->expires_at->getTimestamp(), 5);

        $detail = $this->asOwner($tenant)->portal('GET', "/portal/api/developer/logs/{$row->public_id}")->assertOk()
            ->assertJsonPath('response_body.id', $id)->assertJsonPath('request.status', 200);
        $curl = $this->str($detail->json('curl'));
        $this->assertStringContainsString("curl -X POST 'https://".$this->str(config('platform.host'))."/v1/estimates'", $curl);
        $this->assertStringContainsString('hw_live_<your_key>', $curl);
        $this->assertStringContainsString('Idempotency-Key: $(uuidgen)', $curl);
        $this->assertStringNotContainsString($secret, $curl);
    }

    public function test_a_photo_is_kept_as_its_hash_type_and_size(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant);
        [, $secret] = $this->key($tenant);
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $this->estimate($secret, ['input' => ['images' => [['data' => $png, 'mime' => 'image/png']]]]);

        $log = ApiRequestLog::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
        $image = $this->arr(data_get($log->request_body, 'input.images.0'));
        $this->assertSame(['sha256', 'mime', 'bytes'], array_keys($image));
        $this->assertSame(hash('sha256', (string) base64_decode($png, true)), $image['sha256'] ?? null);
        $this->assertStringNotContainsString($png, (string) json_encode($log->request_body));
    }

    public function test_the_list_filters_and_another_owner_reads_nothing(): void
    {
        $tenant = $this->tenant();
        [, $live] = $this->key($tenant);
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        $this->api('GET', 'me', $live)->assertOk();
        $this->api('GET', 'estimates/est_missing', $live)->assertNotFound();
        $this->api('GET', 'me', $test)->assertOk();
        $missing = ApiRequest::query()->withoutGlobalScopes()->where('status_code', 404)->firstOrFail();

        $this->asOwner($tenant);
        $this->portal('GET', '/portal/api/developer/logs?environment=live')->assertOk()->assertJsonCount(2, 'data');
        $this->portal('GET', '/portal/api/developer/logs?environment=live&status=error')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.error_code', 'not_found');
        $this->portal('GET', '/portal/api/developer/logs?environment=test')->assertOk()->assertJsonCount(1, 'data');
        $this->portal('GET', "/portal/api/developer/logs?environment=live&request_id={$missing->public_id}")->assertOk()->assertJsonCount(1, 'data');

        $this->asOwner($this->tenant());
        $this->portal('GET', '/portal/api/developer/logs?environment=live')->assertOk()->assertJsonCount(0, 'data');
        $this->portal('GET', "/portal/api/developer/logs/{$missing->public_id}")->assertNotFound();
    }

    public function test_an_expired_body_answers_404_with_the_retention_and_the_purge_erases_it(): void
    {
        $tenant = $this->tenant(['retention_days' => 3]);
        [, $secret] = $this->key($tenant);
        $this->api('GET', 'me', $secret)->assertOk();
        $row = ApiRequest::query()->withoutGlobalScopes()->firstOrFail();
        $this->travel(4)->days();

        $this->asOwner($tenant)->portal('GET', "/portal/api/developer/logs/{$row->public_id}")->assertNotFound()
            ->assertJsonPath('message', 'Request bodies are kept for 3 days, and this one is no longer kept.');
        $this->command('platform:purge-request-logs')->assertSuccessful()->expectsOutput('Erased the bodies of 1 requests and 0 requests past their months.');
        $this->assertSame(0, ApiRequestLog::query()->withoutGlobalScopes()->count());
        $this->assertSame(1, ApiRequest::query()->withoutGlobalScopes()->count());
    }

    public function test_the_request_row_itself_goes_after_thirteen_months(): void
    {
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->api('GET', 'me', $secret)->assertOk();

        $this->travel(13)->months();
        $this->command('platform:purge-request-logs')->assertSuccessful();
        $this->assertSame(1, ApiRequest::query()->withoutGlobalScopes()->count());

        $this->travel(2)->days();
        $this->command('platform:purge-request-logs')->assertSuccessful()->expectsOutputToContain('and 1 requests past their months');
        $this->assertSame(0, ApiRequest::query()->withoutGlobalScopes()->count());
    }

    public function test_with_zero_days_nothing_is_kept(): void
    {
        $tenant = $this->tenant(['retention_days' => 0]);
        [, $secret] = $this->key($tenant);
        $this->api('GET', 'me', $secret)->assertOk();

        $this->assertSame(1, ApiRequest::query()->withoutGlobalScopes()->count());
        $this->assertSame(0, ApiRequestLog::query()->withoutGlobalScopes()->count());
    }
}
