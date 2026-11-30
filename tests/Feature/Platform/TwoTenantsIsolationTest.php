<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Actions\Platform\EventEmitter;
use App\Contracts\Billing\BillingGatewayContract;
use App\Domain\Credits\PricingCatalog;
use App\Enums\Platform\ApiEventType;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantCustomer;
use App\Models\Platform\ApiTenantRecord;
use App\Models\Platform\ApiWebhookEndpoint;
use App\Models\Platform\BillingCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use Override;
use Tests\Feature\Platform\Async\AsyncHelpers;
use Tests\Feature\Platform\Records\RecordsHelpers;
use Tests\Feature\Platform\Webhooks\WebhookHelpers;
use Tests\Support\FakeBillingGateway;
use Tests\TestCase;

/**
 * Every route of routes/platform-v1.php, read from the router, called by a second tenant with every scope: a route
 * that names a row of the first answers 404, and no answer carries any of the first tenant's ids or data.
 */
final class TwoTenantsIsolationTest extends TestCase
{
    use AsyncHelpers;
    use PlatformHelpers;
    use RecordsHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    /** A body each writing route accepts, so the answer comes from the lookup and not from validation. */
    private const array BODIES = [
        'POST v1/estimates' => ['input' => ['text' => 'Install 100 feet of wood privacy fence']],
        'POST v1/estimates/{id}/follow-up' => ['input' => ['messages' => [['role' => 'customer', 'content' => '100 feet']]]],
        'POST v1/customers' => ['external_id' => 'crm-b'],
        'PATCH v1/customers/{id}' => ['name' => 'Taken'],
        'PUT v1/records/{collection}/{id}' => ['payload' => ['owner' => 'b'], 'updated_at_ms' => 1],
        'POST v1/webhook_endpoints' => ['url' => 'https://other.example.com/b', 'events' => ['estimate.completed']],
        'PATCH v1/webhook_endpoints/{id}' => ['description' => 'Taken'],
        'POST v1/billing/checkout' => ['pack' => 'credits_2500', 'success_url' => 'https://other.example.com/ok', 'cancel_url' => 'https://other.example.com/no'],
    ];

    /** @var array<string, string> the first tenant's ids, by the path segment that names them */
    private array $ids = [];

    /** @var list<string> strings that only the first tenant's rows hold */
    private array $marks = [];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeDns();
        $this->receiver();
        $this->setUpPlatform();
        $this->estimator();
    }

    public function test_every_route_keeps_the_first_tenant_out_of_reach_of_the_second(): void
    {
        $this->seedFirstTenant();
        [$b, $secret] = $this->recordsTenant();
        $this->fund($b);
        $this->canBuy($b);
        $routes = $this->platformRoutes();
        $this->assertGreaterThanOrEqual(27, count($routes), 'the router lost platform routes');

        foreach ($routes as [$method, $uri]) {
            $named = str_contains($uri, '{id}');
            $response = $this->api($method, $this->fill($uri), $secret, self::BODIES["{$method} {$uri}"] ?? [], ['Idempotency-Key' => (string) Str::uuid()]);
            // An error's instance repeats the path asked for; everything else must be the second tenant's own.
            $body = (string) preg_replace('/"instance":"[^"]*"/', '', (string) $response->getContent());

            foreach ($this->marks as $mark) {
                $this->assertStringNotContainsString($mark, $body, "{$method} {$uri} answered with the first tenant's {$mark}");
            }

            if ($named && $method !== 'PUT') {
                $this->assertSame(404, $response->getStatusCode(), "{$method} {$uri} reached the first tenant's row: {$body}");
            } else {
                $this->assertLessThan(300, $response->getStatusCode(), "{$method} {$uri} failed for its own tenant: {$body}");
            }
        }

        $this->assertFirstTenantUntouched();
        $this->assertSame(2, ApiTenantRecord::query()->withoutGlobalScopes()->where('external_id', 'shared-id')->count());
    }

    private function seedFirstTenant(): void
    {
        [$a, $secret] = $this->recordsTenant();
        $a->forceFill(['name' => 'Only Tenant A'])->save();
        $this->fund($a);
        $customer = $this->str($this->createCustomer($secret, 'crm-only-a', ['email' => 'only-a@example.com'])->assertCreated()->json('id'));
        $estimate = $this->str($this->estimate($secret, ['customer_id' => $customer, 'metadata' => ['note' => 'only-a-estimate']])->assertOk()->json('id'));
        $this->putRecord($secret, 'jobs', 'shared-id', ['owner' => 'only-a-record'], 5)->assertCreated();
        [$endpoint] = $this->endpoint($a);
        $event = resolve(EventEmitter::class)->emit($a, 'live', ApiEventType::EstimateCompleted, ['id' => $estimate]);

        $this->ids = ['estimates' => $estimate, 'customers' => $customer, 'webhook_endpoints' => $endpoint->public_id, 'events' => $event->public_id, 'records' => 'shared-id'];
        $this->marks = [$a->public_id, 'Only Tenant A', 'crm-only-a', 'only-a@example.com', 'only-a-estimate', 'only-a-record', $estimate, $customer, $endpoint->public_id, $event->public_id];
    }

    /** @return list<array{0: string, 1: string}> method and uri of every route on the API host but its root */
    private function platformRoutes(): array
    {
        $routes = [];
        foreach (Router::getRoutes()->getRoutes() as $route) {
            $this->assertInstanceOf(Route::class, $route);
            if ($route->getDomain() !== config('platform.host') || $route->uri() === 'v1') {
                continue;
            }

            foreach (array_filter($route->methods(), static fn (mixed $method): bool => is_string($method) && $method !== 'HEAD') as $method) {
                $routes[] = [$method, $route->uri()];
            }
        }

        // A PUT makes the second tenant's own record under the same id, so it goes after every read and delete.
        usort($routes, static fn (array $x, array $y): int => ($x[0] === 'PUT') <=> ($y[0] === 'PUT'));

        return $routes;
    }

    /** The uri with the first tenant's id in {id}, chosen by the segment before it. */
    private function fill(string $uri): string
    {
        $path = Str::after($uri, 'v1/');
        if (! str_contains($path, '{')) {
            return $path;
        }

        $this->assertArrayHasKey(Str::before($path, '/'), $this->ids, "no id to try on {$uri}; add one to seedFirstTenant()");

        return str_replace(['{collection}', '{id}'], ['jobs', $this->ids[Str::before($path, '/')]], $path);
    }

    private function assertFirstTenantUntouched(): void
    {
        $customer = ApiTenantCustomer::query()->withoutGlobalScopes()->where('public_id', $this->id('customers'))->first();
        $this->assertInstanceOf(ApiTenantCustomer::class, $customer);
        $this->assertNull($customer->name);
        $this->assertContains(['owner' => 'only-a-record'], ApiTenantRecord::query()->withoutGlobalScopes()->where('external_id', 'shared-id')->pluck('payload')->all());
        $this->assertSame('test', ApiWebhookEndpoint::query()->withoutGlobalScopes()->where('public_id', $this->id('webhook_endpoints'))->value('description'));
        $this->assertTrue(ApiEstimate::query()->withoutGlobalScopes()->where('public_id', $this->id('estimates'))->exists());
    }

    private function id(string $kind): string
    {
        $this->assertArrayHasKey($kind, $this->ids);

        return $this->ids[$kind];
    }

    /** Checkout answers from the fake gateway for a tenant whose billing profile is complete. */
    private function canBuy(ApiTenant $tenant): void
    {
        $this->app->instance(BillingGatewayContract::class, new FakeBillingGateway);
        config(['platform.packs.credits_2500.price' => 'price_2500']);
        $this->app->forgetInstance(PricingCatalog::class);
        BillingCustomer::forTenant($tenant)->forceFill(['legal_name' => 'Other LLC', 'address' => ['line1' => '2 Main', 'postal_code' => '39501', 'country' => 'US']])->save();
    }
}
