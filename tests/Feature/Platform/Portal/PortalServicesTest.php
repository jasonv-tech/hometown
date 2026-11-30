<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Actions\Platform\ListDeveloperActivityAction;
use App\Models\Platform\ApiKeyEvent;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiRequestLog;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\ApiTenantTaskRate;
use App\Models\Platform\BillingCustomer;
use App\Models\TaskRate;
use App\Models\User;
use App\Services\Platform\RequestLogger;
use App\Services\Platform\UsageSeries;
use App\Services\Pricing\TenantRateResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** The portal's services one rule at a time: activity, live key requirements, request bodies, usage counts and task rates. */
final class PortalServicesTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    private const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_activity_merges_both_logs_newest_first_and_keeps_only_named_details(): void
    {
        $tenant = $this->tenant();
        [$key] = $this->key($tenant);
        ApiKeyEvent::query()->delete();
        $this->travelTo(Date::parse('2026-10-01 10:00'));
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'activated', 'details' => ['via' => 'cli', 'secret' => 'x']]);
        $this->travelTo(Date::parse('2026-10-02 10:00'));
        ApiKeyEvent::query()->create(['api_key_id' => $key->id, 'event' => 'paused', 'actor_user_id' => $tenant->owner_user_id, 'details' => array_fill_keys([...ListDeveloperActivityAction::SHOWN, 'ip_hash'], 'v')]);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_stored', 'details' => ['count' => 1]]);
        ApiKeyEvent::query()->create(['api_key_id' => $key->id, 'event' => 'expiring_notice']);

        $items = resolve(ListDeveloperActivityAction::class)->execute($tenant);

        $this->assertSame(['key.paused', 'account.activated'], array_column($items, 'type'));
        [$paused, $activated] = [$this->arr($items[0] ?? null), $this->arr($items[1] ?? null)];
        $this->assertSame([$key->public_id, 'Test key', 'you'], [$paused['key'] ?? null, $paused['key_name'] ?? null, $paused['actor'] ?? null]);
        $this->assertSame(ListDeveloperActivityAction::SHOWN, array_keys($this->arr($paused['details'] ?? null)));
        $this->assertSame([null, null, 'system', ['via' => 'cli']], [$activated['key'] ?? null, $activated['key_name'] ?? null, $activated['actor'] ?? null, $activated['details'] ?? null]);
    }

    public function test_a_terms_acceptance_names_its_version_older_rows_included(): void
    {
        $tenant = $this->tenant();
        $this->travelTo(Date::parse('2026-10-14 10:00'));
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'terms_accepted', 'details' => ['terms_version' => '2026-10-14', 'dpa_version' => '2026-10-14']]);
        $this->travelTo(Date::parse('2026-11-01 10:00'));
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'terms_accepted', 'details' => ['version' => '2026-11-01']]);

        $items = resolve(ListDeveloperActivityAction::class)->execute($tenant);

        $this->assertSame([['version' => '2026-11-01'], ['version' => '2026-10-14']], array_column($items, 'details'));
    }

    public function test_activity_keeps_the_newest_fifty_or_the_limit_asked(): void
    {
        $tenant = $this->tenant();
        foreach (range(1, 52) as $i) {
            $this->travelTo(Date::parse('2026-10-01')->addMinutes($i));
            ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'activated', 'details' => ['via' => (string) $i]]);
        }

        $this->assertCount(50, resolve(ListDeveloperActivityAction::class)->execute($tenant));
        $this->assertSame(['52', '51', '50'], array_column(array_column(resolve(ListDeveloperActivityAction::class)->execute($tenant, 3), 'details'), 'via'));
    }

    public function test_activity_sorts_both_logs_together_before_cutting_to_the_limit(): void
    {
        $tenant = $this->tenant();
        [$key] = $this->key($tenant);
        ApiKeyEvent::query()->delete();
        foreach ([['key', 1], ['account', 2], ['key', 3], ['account', 4]] as [$kind, $minute]) {
            $this->travelTo(Date::parse('2026-10-01')->addMinutes($minute));
            $kind === 'key'
                ? ApiKeyEvent::query()->create(['api_key_id' => $key->id, 'event' => 'resumed', 'details' => ['via' => (string) $minute]])
                : ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'activated', 'details' => ['via' => (string) $minute]]);
        }

        $items = resolve(ListDeveloperActivityAction::class)->execute($tenant, 3);

        $this->assertSame(['4', '3', '2'], array_column(array_column($items, 'details'), 'via'));
    }

    public function test_a_billing_customer_made_after_a_read_of_none_is_the_tenants_at_once(): void
    {
        $tenant = $this->tenant();
        $this->assertNull($tenant->billingCustomer);

        $customer = BillingCustomer::forTenant($tenant);

        $this->assertSame($customer->id, data_get($tenant, 'billingCustomer.id'));
        $this->assertSame($customer->id, BillingCustomer::forTenant($tenant)->id);
        $this->assertSame(1, BillingCustomer::query()->count());
    }

    public function test_the_actor_is_the_owner_the_team_or_hometown(): void
    {
        $tenant = $this->tenant();

        $this->assertSame('system', $tenant->actorOf(null));
        $this->assertSame('you', $tenant->actorOf($tenant->owner_user_id));
        $this->assertSame('you', $tenant->actorOf((string) $tenant->owner_user_id));
        $this->assertSame('team', $tenant->actorOf($tenant->owner_user_id + 1));
        $this->assertSame('team', $tenant->actorOf('someone'));
    }

    public function test_a_live_key_waits_for_each_requirement_in_turn_only_on_portal_accounts(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['email_verified_at' => null, 'phone' => '+16015550123'])->save();
        $tenant = $this->tenant(['owner_user_id' => $owner->id, 'origin' => 'portal']);

        $this->assertNull($this->tenant(['owner_user_id' => $owner->id, 'origin' => 'admin'])->liveKeyBlocker($owner));
        $this->assertSame('Verify your email address before making a live key.', $tenant->liveKeyBlocker($owner));
        $owner->forceFill(['email_verified_at' => now(), 'phone' => '   '])->save();
        $this->assertSame('Add a phone number to your account before making a live key.', $tenant->liveKeyBlocker($owner));
        $owner->forceFill(['phone' => null])->save();
        $this->assertSame('Add a phone number to your account before making a live key.', $tenant->liveKeyBlocker($owner));
        $owner->forceFill(['phone' => '+16015550123'])->save();
        $this->assertSame('A live key needs a card on file. Add one in Billing.', $tenant->liveKeyBlocker($owner));
        $customer = BillingCustomer::query()->create(['owner_type' => 'api_tenant', 'owner_id' => $tenant->id, 'email' => 'b@example.com', 'country' => 'US', 'currency' => 'USD', 'stripe_customer_id' => 'cus_card']);
        $tenant->forceFill(['billing_customer_id' => $customer->id])->save();
        $this->assertSame('A live key needs a card on file. Add one in Billing.', $tenant->refresh()->liveKeyBlocker($owner), 'a Stripe customer without a saved card is not a card on file');
        $customer->forceFill(['card_on_file' => true])->save();
        $this->assertNull($tenant->refresh()->liveKeyBlocker($owner));
    }

    public function test_the_logger_keeps_path_bodies_and_photo_hashes_for_the_retention(): void
    {
        $tenant = $this->tenant(['retention_days' => 45]);
        $body = ['input' => ['text' => 'Fence', 'images' => [
            ['data' => 'data:image/png;base64,'.self::PNG, 'mime' => 'image/png'],
            ['data' => '%%% not base64', 'mime' => 'image/jpeg'],
            ['mime' => 'image/webp'],
            'not an object',
        ]], 'metadata' => ['a' => '1']];

        $log = $this->logged($tenant, Request::create('/v1/estimates?limit=2', 'POST', [], [], [], [], (string) json_encode($body)), new JsonResponse(['id' => 'est_1']));

        $this->assertSame('/v1/estimates?limit=2', $log->path);
        $this->assertSame([
            ['sha256' => hash('sha256', (string) base64_decode(self::PNG, true)), 'mime' => 'image/png', 'bytes' => strlen((string) base64_decode(self::PNG, true))],
            ['sha256' => null, 'mime' => 'image/jpeg', 'bytes' => null],
            ['sha256' => null, 'mime' => 'image/webp', 'bytes' => null],
            ['sha256' => null, 'mime' => null, 'bytes' => null],
        ], data_get($log->request_body, 'input.images'));
        $this->assertSame(['text' => 'Fence'], array_diff_key($this->arr(data_get($log->request_body, 'input')), ['images' => true]));
        $this->assertSame(['id' => 'est_1'], $log->response_body);
        $this->assertSame(now()->addDays(30)->toDateString(), $log->expires_at->toDateString());
    }

    public function test_the_logger_keeps_bodies_without_photos_as_sent_and_notes_large_ones(): void
    {
        $tenant = $this->tenant(['retention_days' => 2]);
        config(['platform.portal.log_body_bytes' => 40]);

        $get = $this->logged($tenant, Request::create('/v1/me', 'GET'), new Response('not json'));
        $this->assertSame('/v1/me', $get->path);
        $this->assertNull($get->request_body);
        $this->assertNull($get->response_body);
        $this->assertSame(now()->addDays(2)->toDateString(), $get->expires_at->toDateString());

        $plain = $this->logged($tenant, Request::create('/v1/estimates', 'POST', [], [], [], [], (string) json_encode(['input' => ['text' => 'ok']])), new JsonResponse(['note' => str_repeat('y', 60)]));
        $this->assertSame(['input' => ['text' => 'ok']], $plain->request_body);
        $this->assertSame(['omitted' => 'The body was larger than 0 KB and was not kept.'], $plain->response_body);

        $other = $this->logged($tenant, Request::create('/v1/estimates', 'POST', [], [], [], [], (string) json_encode(['input' => 'text'])), new JsonResponse([]));
        $this->assertSame(['input' => 'text'], $other->request_body);
    }

    public function test_the_logger_keeps_nothing_with_zero_days(): void
    {
        $tenant = $this->tenant(['retention_days' => 0]);

        resolve(RequestLogger::class)->record($this->row($tenant), $tenant, Request::create('/v1/me', 'GET'), new JsonResponse([]));

        $this->assertSame(0, ApiRequestLog::query()->withoutGlobalScopes()->count());
    }

    public function test_a_count_from_the_database_reads_as_an_integer(): void
    {
        $this->assertSame(7, UsageSeries::count('7'));
        $this->assertSame(7, UsageSeries::count(7));
        $this->assertSame(0, UsageSeries::count(null));
        $this->assertSame(0, UsageSeries::count('x'));
    }

    public function test_a_task_row_rate_of_zero_or_none_falls_back_to_the_account_rate(): void
    {
        // A task in memory: the catalog ships with the private package, and this needs only its numbers.
        $task = new TaskRate()->forceFill(['id' => 41, 'setup_hours' => 2.0, 'hours_per_unit' => 0.14, 'typical_hourly' => 72.0]);
        $row = new ApiTenantTaskRate(['task_rate_id' => $task->id, 'hourly_rate' => 0.0]);
        $none = new ApiTenantTaskRate(['task_rate_id' => $task->id, 'hourly_rate' => null, 'setup_hours' => 9.0]);
        $set = new ApiTenantTaskRate(['task_rate_id' => $task->id, 'hourly_rate' => 0.5]);

        $this->assertSame([80.0, 'tenant'], new TenantRateResolver(null, 80.0, [$row])->resolve($task));
        $this->assertSame([80.0, 'tenant'], new TenantRateResolver(null, 80.0, [$none])->resolve($task));
        $this->assertSame([0.5, 'tenant'], new TenantRateResolver(null, 80.0, [$set])->resolve($task));
        $this->assertEqualsWithDelta(9.0, (float) new TenantRateResolver(null, 80.0, [$none])->overlay($task)->setup_hours, PHP_FLOAT_EPSILON);
        $this->assertSame((float) $task->hours_per_unit, (float) new TenantRateResolver(null, 80.0, [$none])->overlay($task)->hours_per_unit);
        $this->assertSame($task, new TenantRateResolver(null, 80.0, [])->overlay($task));
    }

    private function row(ApiTenant $tenant): ApiRequest
    {
        return ApiRequest::query()->create([
            'public_id' => 'req_'.Str::ulid(), 'api_tenant_id' => $tenant->id, 'environment' => 'live', 'method' => 'GET', 'route' => 'v1/me',
            'api_version' => '2026-10-05', 'status_code' => 200, 'credits_charged' => 0, 'latency_ms' => 1, 'occurred_at' => now(),
        ]);
    }

    private function logged(ApiTenant $tenant, Request $request, Response|JsonResponse $response): ApiRequestLog
    {
        $row = $this->row($tenant);
        resolve(RequestLogger::class)->record($row, $tenant, $request, $response);

        return ApiRequestLog::query()->withoutGlobalScopes()->where('api_request_id', $row->id)->firstOrFail();
    }
}
