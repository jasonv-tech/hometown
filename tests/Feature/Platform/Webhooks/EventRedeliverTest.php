<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** An event of the last 30 days is sent again with the same body; an older one, or one of the other environment, is refused. */
final class EventRedeliverTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeDns();
        $this->receiver();
    }

    public function test_the_same_body_goes_again_to_every_listening_endpoint_or_to_the_one_named(): void
    {
        [, $key] = $this->key($tenant = $this->tenant());
        [$first] = $this->endpoint($tenant);
        $this->endpoint($tenant, events: ['estimate.completed'], url: 'https://hooks.example.com/second');
        $event = resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);
        $this->assertCount(2, $this->received);

        $this->api('POST', "events/{$event->public_id}/redeliver", $key)->assertStatus(202)->assertJsonPath('id', $event->public_id)->assertJsonPath('deliveries_queued', 2);
        $this->api('POST', "events/{$event->public_id}/redeliver", $key, ['endpoint' => $first->public_id])->assertStatus(202)->assertJsonPath('deliveries_queued', 1);

        $this->assertCount(5, $this->received);
        $this->assertSame($this->deliveredRaw(), $this->deliveredRaw(4));
        $this->assertCount(5, $this->arr($this->api('GET', "events/{$event->public_id}", $key)->assertOk()->json('deliveries')));
    }

    public function test_an_old_event_or_one_of_the_other_environment_is_not_redeliverable(): void
    {
        $tenant = $this->tenant();
        [, $live] = $this->key($tenant);
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        $event = resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        $this->api('POST', "events/{$event->public_id}/redeliver", $test)->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->api('GET', "events/{$event->public_id}", $test)->assertNotFound();

        ApiEvent::query()->whereKey($event->id)->update(['occurred_at' => now()->subDays(31)]);
        $this->api('POST', "events/{$event->public_id}/redeliver", $live)->assertStatus(422)->assertJsonPath('code', 'event_not_redeliverable');
        $this->api('POST', 'events/evt_nope/redeliver', $live)->assertNotFound();
    }

    public function test_events_list_newest_first_by_type_with_a_cursor(): void
    {
        [, $key] = $this->key($tenant = $this->tenant());
        $emitter = resolve(EventEmitter::class);
        $a = $emitter->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);
        $b = $emitter->emit($tenant, 'live', ApiEventType::CreditsLow, ['object' => 'balance']);
        $c = $emitter->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_2']);
        $emitter->emit($tenant, 'test', ApiEventType::EstimateCompleted, ['id' => 'est_3']);

        $this->api('GET', 'events?limit=2', $key)->assertOk()->assertJsonPath('has_more', true)->assertJsonPath('data.0.id', $c->public_id)->assertJsonPath('data.1.id', $b->public_id);
        $this->api('GET', "events?starting_after={$b->public_id}", $key)->assertJsonPath('has_more', false)->assertJsonPath('data.0.id', $a->public_id);
        $this->assertSame([$c->public_id, $a->public_id], array_column($this->arr($this->api('GET', 'events?type=estimate.completed', $key)->json('data')), 'id'));
        $this->api('GET', 'events?type=estimate.done', $key)->assertStatus(400)->assertJsonPath('param', 'type');
        $this->api('GET', 'events?colour=red', $key)->assertStatus(400)->assertJsonPath('param', 'colour');
    }
}
