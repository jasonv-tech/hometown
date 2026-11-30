<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Enums\Platform\ApiEventType;
use App\Exceptions\PublicApi\Problem;
use App\Http\Resources\PublicApi\CustomerResource;
use App\Http\Resources\PublicApi\EstimateResource;
use App\Http\Resources\PublicApi\RecordResource;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiTenantCustomer;
use App\Models\Platform\ApiTenantRecord;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * public/openapi/v1.json is the contract a tenant builds on: every route of the
 * API is in it and nothing else, its error codes are the code's, and an estimate
 * has exactly the fields it documents.
 */
final class OpenApiContractTest extends TestCase
{
    public function test_every_route_is_documented_and_nothing_else(): void
    {
        $this->assertSame($this->routes(), $this->documented());
    }

    public function test_the_error_codes_and_the_version_are_the_codes(): void
    {
        $spec = $this->spec();

        $this->assertEqualsCanonicalizing(array_keys(Problem::CATALOGUE), data_get($spec, 'components.schemas.ErrorCode.x-extensible-enum'));
        $this->assertSame(config('platform.current_version'), data_get($spec, 'info.version'));
    }

    public function test_an_estimate_has_the_fields_the_contract_documents(): void
    {
        $estimate = new ApiEstimate([
            'environment' => 'live', 'region_code' => 'US-MS', 'currency' => 'USD', 'locale' => 'en-US', 'input_kind' => 'text', 'status' => 'priced',
            'scope' => ['task' => 'home-improvement.fence.install', 'trade' => 'fence', 'action' => 'install', 'unit' => 'linear_foot', 'quantity' => 100, 'confidence' => 'high'],
            'quote' => ['task_slug' => 'home-improvement.fence.install', 'labor_hours' => 18.0, 'elapsed_hours' => 9.45, 'crew_size' => 2, 'hourly_rate' => 55.0, 'rate_source' => 'typical', 'price_min' => 792.0, 'price_max' => 1188.0, 'exact_match' => true, 'calendar' => ['days' => 2], 'steps' => ['Scope: 100 linear foot of fence'], 'quantity' => 100.0],
            'extras' => [], 'unpriced' => [], 'price_min_cents' => 79200, 'price_max_cents' => 118800, 'model_calls' => 1, 'credits_charged' => 10,
        ]);
        $estimate->public_id = 'est_test';
        $estimate->created_at = now();

        $documented = array_keys((array) data_get($this->spec(), 'components.schemas.Estimate.properties'));
        // Two members are optional: error, exactly when the estimate failed, and customer_id, when it is linked to one.
        $this->assertEqualsCanonicalizing(array_values(array_diff($documented, ['error', 'customer_id'])), array_keys(EstimateResource::of($estimate)));

        $estimate->forceFill(['api_tenant_customer_id' => 1])->setRelation('customer', new ApiTenantCustomer(['public_id' => 'cus_test']));
        $this->assertSame('cus_test', EstimateResource::of($estimate)['customer_id'] ?? null);
        $estimate->forceFill(['status' => 'failed', 'decline_reason' => 'model_unavailable', 'scope' => null, 'quote' => null, 'price_min_cents' => null, 'price_max_cents' => null]);
        $this->assertEqualsCanonicalizing($documented, array_keys(EstimateResource::of($estimate)));
    }

    public function test_a_customer_and_a_record_have_the_fields_the_contract_documents(): void
    {
        $customer = new ApiTenantCustomer(['external_id' => 'crm-1', 'environment' => 'test']);
        $customer->public_id = 'cus_test';
        $customer->setAttribute('estimates_count', 0);

        $record = new ApiTenantRecord(['environment' => 'test', 'collection' => 'jobs', 'external_id' => 'job-1', 'payload' => ['a' => 1], 'updated_at_ms' => 1]);

        $this->assertEqualsCanonicalizing(array_keys((array) data_get($this->spec(), 'components.schemas.Customer.properties')), array_keys(CustomerResource::of($customer)));
        $this->assertEqualsCanonicalizing(array_keys((array) data_get($this->spec(), 'components.schemas.Record.properties')), array_keys(RecordResource::of($record)));
    }

    public function test_every_event_sent_is_a_documented_webhook(): void
    {
        $sent = [...ApiEventType::subscribable(), ApiEventType::WebhookTest->value];
        $this->assertEqualsCanonicalizing($sent, array_keys((array) data_get($this->spec(), 'webhooks')));
        $this->assertEqualsCanonicalizing($sent, data_get($this->spec(), 'components.schemas.EventType.x-extensible-enum'));
        $this->assertEqualsCanonicalizing(ApiEventType::subscribable(), data_get($this->spec(), 'components.schemas.CreateWebhookEndpoint.properties.events.items.enum'));
    }

    /** @return list<string> "method /path" of every route on the API's host */
    private function routes(): array
    {
        $routes = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($route->getDomain() === config('platform.host')) {
                $routes = [...$routes, ...$this->operations($route)];
            }
        }

        sort($routes);

        return $routes;
    }

    /** @return list<string> */
    private function operations(\Illuminate\Routing\Route $route): array
    {
        $path = in_array($route->uri(), ['v1', 'v1/'], true) ? '/' : (string) preg_replace('#^v1#', '', $route->uri());

        return array_values(array_map(static fn (string $method): string => strtolower($method).' '.$path, array_filter($route->methods(), static fn (mixed $method): bool => is_string($method) && $method !== 'HEAD')));
    }

    /** @return list<string> "method /path" of every operation in the contract */
    private function documented(): array
    {
        $documented = [];
        foreach ((array) data_get($this->spec(), 'paths') as $path => $operations) {
            foreach (array_keys((array) $operations) as $method) {
                if ($method !== 'parameters') {
                    $documented[] = "{$method} {$path}";
                }
            }
        }

        sort($documented);

        return $documented;
    }

    /** @return array<mixed, mixed> */
    private function spec(): array
    {
        $spec = json_decode((string) file_get_contents(public_path('openapi/v1.json')), true);
        $this->assertIsArray($spec);

        return $spec;
    }
}
