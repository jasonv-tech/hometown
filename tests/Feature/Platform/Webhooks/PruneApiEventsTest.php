<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use App\Jobs\Platform\PruneApiEventsJob;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiWebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Events are kept 30 days, then deleted with their deliveries. */
final class PruneApiEventsTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_events_older_than_thirty_days_go_with_their_deliveries(): void
    {
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant();
        $this->endpoint($tenant);
        $emitter = resolve(EventEmitter::class);
        $old = $emitter->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_old']);
        $kept = $emitter->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_new']);
        ApiEvent::query()->whereKey($old->id)->update(['occurred_at' => now()->subDays(30)->subMinute()]);
        ApiEvent::query()->whereKey($kept->id)->update(['occurred_at' => now()->subDays(29)]);

        (new PruneApiEventsJob)->handle();

        $this->assertSame([$kept->id], ApiEvent::query()->pluck('id')->all());
        $this->assertSame([$kept->id], ApiWebhookDelivery::query()->pluck('api_event_id')->all());
    }

    public function test_an_estimate_past_its_retention_takes_its_events_with_it(): void
    {
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant(['retention_days' => 7]);
        [$key] = $this->key($tenant);
        $estimate = ApiEstimate::withoutGlobalScopes()->create([
            'api_tenant_id' => $tenant->id, 'api_key_id' => $key->id, 'environment' => 'live', 'region_code' => 'US-MS', 'currency' => 'USD',
            'locale' => 'en-US', 'input_kind' => 'text', 'input_hash' => str_repeat('0', 64), 'status' => 'priced', 'expires_at' => now()->addDays(7),
        ]);
        $kept = resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::CreditsLow, ['object' => 'balance']);
        resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => $estimate->public_id], $estimate->public_id);

        $this->travel(8)->days();
        $this->command('platform:purge-estimates')->assertSuccessful()->execute();

        $this->assertSame([$kept->id], ApiEvent::query()->pluck('id')->all());
    }
}
