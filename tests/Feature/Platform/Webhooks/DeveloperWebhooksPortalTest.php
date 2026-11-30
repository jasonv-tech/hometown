<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use App\Http\Middleware\RequireConfirmedPassword;
use App\Models\Platform\ApiWebhookEndpoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** The owner manages endpoints in the portal with the same rules as the API; each write asks for the password, and nobody else's endpoint answers. */
final class DeveloperWebhooksPortalTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    /**
     * Opening the account and the playground's call change nothing of an existing account, and accepting the
     * terms only adds a consent the signup takes the same way, so none of them asks for the password.
     */
    private const array WITHOUT_PASSWORD = ['portal/api/developer/signup', 'portal/api/developer/playground', 'portal/api/developer/legal/accept'];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeDns();
        $this->receiver();
        config(['platform.webhooks.egress_ip' => '203.0.113.10']);
    }

    public function test_the_page_shows_both_environments_and_the_egress_address(): void
    {
        $tenant = $this->tenant();
        $this->endpoint($tenant, 'live');
        $this->endpoint($tenant, 'test', url: 'https://hooks.example.com/test');
        resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        $page = $this->actingAs($this->ownerOf($tenant))->get('/portal/developer/webhooks')->assertOk()->assertSeeHtml('<title>Webhooks · Hometown Workforce</title>')->assertViewHas('page', 'developer-webhooks');
        $props = $page->viewData('props');
        $this->assertIsArray($props);
        $endpoints = $props['endpoints'] ?? null;
        $this->assertTrue(is_array($endpoints) && count($endpoints) === 2 && data_get($endpoints, '0.secret') === null && data_get($endpoints, '0.secret_prefix') !== null);
        $this->assertSame(['estimate.completed', 1, 1], [data_get($props, 'events.0.type'), data_get($props, 'events.0.delivered'), data_get($props, 'events.0.endpoints')]);
        $this->assertSame('203.0.113.10', $props['egressIp'] ?? null);
        $this->assertNotContains('webhook.test', is_array($props['eventTypes'] ?? null) ? $props['eventTypes'] : ['webhook.test']);
        $this->actingAs(User::factory()->create())->get('/portal/developer/webhooks')->assertOk()
            ->assertViewHas('props', fn (mixed $p): bool => is_array($p) && array_key_exists('tenant', $p) && $p['tenant'] === null);
    }

    public function test_creating_asks_for_the_password_then_shows_the_secret_once(): void
    {
        $tenant = $this->tenant();
        $this->actingAs($this->ownerOf($tenant));
        $body = ['environment' => 'test', 'url' => 'https://hooks.example.com/hometown', 'events' => ['estimate.completed']];

        $this->postJson('/portal/api/developer/webhooks', $body)->assertStatus(423);
        $this->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);
        $created = $this->postJson('/portal/api/developer/webhooks', $body)->assertCreated()->assertJsonPath('endpoint.environment', 'test');

        $this->assertStringStartsWith('hwsec_', $this->str($created->json('secret')));
        $this->assertSame(substr($this->str($created->json('secret')), 0, 12), $created->json('endpoint.secret_prefix'));
        $this->postJson('/portal/api/developer/webhooks', ['url' => 'http://hooks.example.com/x'] + $body)
            ->assertStatus(422)->assertJsonPath('errors.url.0', 'The URL must use HTTPS.');
    }

    public function test_the_owner_tests_rotates_disables_and_deletes_and_nobody_else_can(): void
    {
        $tenant = $this->tenant();
        [$endpoint] = $this->endpoint($tenant);
        [$theirs] = $this->endpoint($this->tenant(), url: 'https://hooks.example.com/theirs');
        $this->actingAs($this->ownerOf($tenant))->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);
        $base = '/portal/api/developer/webhooks/';

        $this->postJson($base.$theirs->public_id.'/test')->assertNotFound();
        $this->patchJson($base.$theirs->public_id, ['status' => 'disabled'])->assertNotFound();
        $event = $this->str($this->postJson($base.$endpoint->public_id.'/test')->assertStatus(202)->assertJsonPath('event.type', 'webhook.test')->json('event.id'));
        $this->getJson($base.'events/'.$event)->assertOk()->assertJsonPath('event.deliveries.0.status_code', 200);
        $this->postJson($base.$endpoint->public_id.'/rotate')->assertOk()->assertJsonPath('endpoint.id', $endpoint->public_id);
        $this->patchJson($base.$endpoint->public_id, ['status' => 'disabled'])->assertOk()->assertJsonPath('endpoint.disabled_reason', 'disabled_by_owner');
        $this->deleteJson($base.$endpoint->public_id)->assertOk();

        $this->assertSame([$theirs->id], ApiWebhookEndpoint::query()->pluck('id')->all());
    }

    public function test_an_event_is_sent_again_from_the_portal(): void
    {
        $tenant = $this->tenant();
        $this->endpoint($tenant);
        $event = resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);
        $other = resolve(EventEmitter::class)->emit($this->tenant(), 'live', ApiEventType::EstimateCompleted, ['id' => 'est_2']);
        $this->actingAs($this->ownerOf($tenant))->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);

        $this->postJson("/portal/api/developer/events/{$event->public_id}/redeliver")->assertStatus(202)->assertJsonPath('queued', 1)->assertJsonPath('event.attempts', 2);
        $this->postJson("/portal/api/developer/events/{$other->public_id}/redeliver")->assertNotFound();
    }

    public function test_every_write_sits_behind_the_password(): void
    {
        $writes = collect(Route::getRoutes()->getRoutes())->filter(fn (\Illuminate\Routing\Route $r): bool => str_starts_with($r->uri(), 'portal/api/developer/')
            && ! in_array($r->uri(), self::WITHOUT_PASSWORD, true)
            && collect($r->methods())->intersect(['POST', 'PUT', 'PATCH', 'DELETE'])->isNotEmpty());

        $this->assertCount(18, $writes);
        foreach ($writes as $route) {
            $this->assertContains('password.confirm', $route->gatherMiddleware(), $route->uri());
        }
    }

    public function test_an_event_one_endpoint_took_and_a_disabled_one_missed_reads_as_partly_delivered(): void
    {
        Http::fake(['https://other.example.com/*' => Http::response('down', 500)]);
        $tenant = $this->tenant();
        $this->endpoint($tenant);
        $this->endpoint($tenant, url: 'https://other.example.com/down');
        resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        $this->actingAs($this->ownerOf($tenant))->get('/portal/developer/webhooks')->assertOk()
            ->assertViewHas('props', fn (mixed $p): bool => data_get($p, 'events.0.endpoints') === 2 && data_get($p, 'events.0.delivered') === 1 && data_get($p, 'events.0.retrying') === false);
    }
}
