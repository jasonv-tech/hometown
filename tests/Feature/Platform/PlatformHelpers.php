<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Actions\Credits\GrantCreditsAction;
use App\Contracts\Pricing\TaskRateSeedContract;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Enums\Platform\ApiKeyScope;
use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Models\User;
use App\Services\Platform\ApiKeyService;
use App\Support\LegalTerms;
use App\Support\Typed;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/** A tenant, its keys, and a model that answers what the test says. */
trait PlatformHelpers
{
    /** @var list<array<string, mixed>> what the extractor answers, in order */
    protected array $readings = [];

    protected bool $flagged = false;

    protected int $modelCalls = 0;

    protected function setUpPlatform(): void
    {
        config(['services.openai.key' => 'sk-test', 'engine.research.enabled' => false, 'platform.moderation.enabled' => true]);
        resolve(TaskRateSeedContract::class)->seed();
        Cache::flush();
        Http::fake(function (Request $request): PromiseInterface {
            if (str_contains($request->url(), '/moderations')) {
                return Http::response(['results' => [['flagged' => $this->flagged]]]);
            }

            $this->modelCalls++;
            $content = $this->schemaName($request) === 'photo_job'
                ? ['job_text' => 'Repair about 20 feet of wooden fence', 'title' => 'Fence repair', 'time_hours' => 4, 'confidence' => 'medium']
                : array_shift($this->readings);

            return $content === null
                ? Http::response(['error' => 'down'], 503)
                : Http::response(['choices' => [['message' => ['content' => json_encode($content)]]]]);
        });
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return non-empty-array<string, mixed>
     */
    protected function reading(array $fields = []): array
    {
        return [
            'task' => 'home-improvement.fence.install', 'quantity' => 100, 'crew_size' => null, 'confidence' => 'high',
            'clarification' => null, 'action_stated' => true, 'other_jobs' => null, 'estimated_hours' => null, ...Typed::keyed($fields),
        ];
    }

    /**
     * An active account that accepted the terms in force, as every account does at signup.
     *
     * @param  array<string, mixed>  $fields
     */
    protected function tenant(array $fields = []): ApiTenant
    {
        $owner = User::factory()->create();
        $tenant = new ApiTenant;
        $tenant->forceFill([
            'owner_user_id' => $owner->id, 'name' => 'Gulf Estimates', 'slug' => 'gulf-'.Str::lower(Str::random(6)),
            'status' => ApiTenantStatus::Active, 'country_code' => 'US', 'currency' => 'USD', 'locale' => 'en-US',
            'timezone' => 'America/Chicago', 'region_code' => 'US-MS', 'billing_email' => $owner->email,
            'terms_version' => LegalTerms::current(), 'terms_accepted_at' => now(), 'dpa_accepted_at' => now(), ...Typed::keyed($fields),
        ])->save();

        return $tenant->refresh();
    }

    /**
     * @param  list<string>|null  $scopes
     * @param  list<string>|null  $cidrs
     * @return array{0: ApiKey, 1: string}
     */
    protected function key(ApiTenant $tenant, ApiKeyEnvironment $env = ApiKeyEnvironment::Live, ?array $scopes = null, ?array $cidrs = null): array
    {
        return resolve(ApiKeyService::class)->issue($tenant, $env, 'Test key', $scopes ?? ApiKeyScope::values(), $cidrs);
    }

    protected function fund(ApiTenant $tenant, int $credits = 1000): void
    {
        resolve(GrantCreditsAction::class)->execute($tenant, $credits, null, 'admin', 'test-'.Str::ulid());
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    protected function api(string $method, string $path, string $secret, array $body = [], array $headers = []): TestResponse
    {
        return $this->json($method, 'https://'.config('platform.host').'/v1/'.ltrim($path, '/'), $body, ['Authorization' => 'Bearer '.$secret, ...$headers]);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return TestResponse<Response>
     */
    protected function estimate(string $secret, array $body = [], ?string $idempotency = null): TestResponse
    {
        return $this->api('POST', 'estimates', $secret, ['input' => ['text' => 'Install 100 feet of wood privacy fence'], ...$body], ['Idempotency-Key' => $idempotency ?? (string) Str::uuid()]);
    }

    /** The json_schema name a model call asks for, when it asks for one. */
    private function schemaName(Request $request): ?string
    {
        $format = data_get($request->data(), 'response_format');
        $schema = is_array($format) ? ($format['json_schema'] ?? null) : null;
        $name = is_array($schema) ? ($schema['name'] ?? null) : null;

        return is_string($name) ? $name : null;
    }
}
