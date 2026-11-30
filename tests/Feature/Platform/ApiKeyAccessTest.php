<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\ApiRequest;
use App\Models\User;
use App\Services\Platform\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\TestCase;

/** Only a key opens the API: no session, no cookie, and each refusal says why. */
final class ApiKeyAccessTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_a_valid_key_is_answered_with_the_tenant_its_version_and_no_cache(): void
    {
        $tenant = $this->tenant();
        [$key, $secret] = $this->key($tenant);

        $this->api('GET', 'me', $secret)->assertOk()
            ->assertJsonPath('tenant.id', $tenant->public_id)
            ->assertJsonPath('key.environment', 'live')
            ->assertJsonPath('api_version', config('platform.current_version'))
            ->assertHeader('Hometown-Version', config('platform.current_version'))
            ->assertHeader('X-RateLimit-Limit', '60')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Request-Id');
        $this->assertSame(1, ApiRequest::count());
        $this->assertNotNull($key->refresh()->last_used_at);
    }

    public function test_every_way_in_without_a_good_key_is_refused_as_problem_details(): void
    {
        $tenant = $this->tenant();
        [$key, $secret] = $this->key($tenant);

        $this->json('GET', 'https://'.config('platform.host').'/v1/me')->assertStatus(401)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('WWW-Authenticate', 'Bearer realm="'.config('platform.host').'"')
            ->assertJsonPath('code', 'api_key_missing')
            ->assertJsonPath('type', config('platform.errors_base').'api-key-missing');

        // A checksum that does not add up never reaches the database.
        DB::enableQueryLog();
        $tampered = substr($secret, 0, -1).(str_ends_with($secret, 'x') ? 'y' : 'x');
        $this->api('GET', 'me', $tampered)->assertStatus(401)->assertJsonPath('code', 'api_key_invalid');
        $this->assertSame([], array_filter(DB::getQueryLog(), fn (array $q): bool => str_contains($q['query'], 'api_keys')));
        DB::disableQueryLog();

        resolve(ApiKeyService::class)->revoke($key);
        $this->api('GET', 'me', $secret)->assertStatus(401)->assertJsonPath('code', 'api_key_revoked');

        [$paused, $pausedSecret] = $this->key($tenant);
        $paused->forceFill(['paused_at' => now()])->save();
        $this->api('GET', 'me', $pausedSecret)->assertStatus(403)->assertJsonPath('code', 'api_key_paused');

        [, $other] = $this->key($tenant);
        $tenant->forceFill(['status' => ApiTenantStatus::Suspended])->save();
        $this->api('GET', 'me', $other)->assertStatus(403)->assertJsonPath('code', 'tenant_suspended');
    }

    public function test_a_session_cookie_opens_nothing(): void
    {
        $this->actingAs(User::factory()->create());

        $this->json('GET', 'https://'.config('platform.host').'/v1/me')->assertStatus(401)->assertJsonPath('code', 'api_key_missing');
    }

    public function test_an_allowlisted_key_works_only_from_its_addresses(): void
    {
        [, $secret] = $this->key($this->tenant(), cidrs: ['203.0.113.0/24']);

        $this->api('GET', 'me', $secret)->assertStatus(403)->assertJsonPath('code', 'ip_not_allowed');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->api('GET', 'me', $secret)->assertOk();
    }

    public function test_a_key_without_the_scope_is_refused(): void
    {
        [, $secret] = $this->key($this->tenant(), scopes: ['estimates:read']);

        $this->estimate($secret)->assertStatus(403)->assertJsonPath('code', 'scope_missing')->assertJsonPath('param', 'scope');
    }

    public function test_an_unknown_version_is_refused_and_an_unknown_path_is_not_found(): void
    {
        [, $secret] = $this->key($this->tenant());

        $this->api('GET', 'me', $secret, headers: ['Hometown-Version' => '2020-01-01'])->assertStatus(400)->assertJsonPath('param', 'Hometown-Version');
        $this->api('GET', 'nothing-here', $secret)->assertStatus(404)->assertJsonPath('code', 'not_found');
    }

    public function test_rotating_keeps_the_old_key_for_a_week(): void
    {
        [$old, $oldSecret] = $this->key($this->tenant());
        [, $newSecret] = resolve(ApiKeyService::class)->rotate($old);

        $this->api('GET', 'me', $oldSecret)->assertOk();
        $this->api('GET', 'me', $newSecret)->assertOk();
        $this->travel(8)->days();
        $this->api('GET', 'me', $oldSecret)->assertStatus(401)->assertJsonPath('code', 'api_key_expired');
    }

    public function test_rotating_an_expired_key_does_not_revive_it(): void
    {
        [$old, $oldSecret] = $this->key($this->tenant());
        $old->forceFill(['expires_at' => now()->subDay()])->save();

        resolve(ApiKeyService::class)->rotate($old);

        $this->api('GET', 'me', $oldSecret)->assertStatus(401)->assertJsonPath('code', 'api_key_expired');
    }

    public function test_maintenance_is_a_503_with_a_retry(): void
    {
        [, $secret] = $this->key($this->tenant());
        $this->command('down')->assertSuccessful();

        try {
            $this->api('GET', 'me', $secret)->assertStatus(503)->assertJsonPath('code', 'service_unavailable')->assertHeader('Retry-After', '60');
        } finally {
            $this->command('up');
        }
    }

    public function test_the_minute_limit_answers_429_with_its_headers(): void
    {
        $tenant = $this->tenant(['rate_limit_per_minute' => 2]);
        [, $secret] = $this->key($tenant, ApiKeyEnvironment::Test);

        $this->api('GET', 'me', $secret)->assertOk()->assertHeader('X-RateLimit-Remaining', '1');
        $this->api('GET', 'me', $secret)->assertOk();
        $this->api('GET', 'me', $secret)->assertStatus(429)->assertJsonPath('code', 'rate_limited')->assertHeader('Retry-After')->assertHeader('RateLimit-Policy', '2;w=60');
    }
}
