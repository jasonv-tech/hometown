<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Actions\Platform\PauseApiKeyAction;
use App\Models\Platform\ApiKeyEvent;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** The dashboard's figures and activity, and the keys page's pause, resume, address list and pause on unusual traffic. */
final class DeveloperPagesTest extends TestCase
{
    use PlatformHelpers;
    use PortalHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_the_dashboard_counts_live_calls_and_says_who_changed_what(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant, 500);
        [$key, $live] = $this->key($tenant);
        $this->api('GET', 'me', $live)->assertOk();
        $this->api('GET', 'estimates/est_missing', $live)->assertNotFound();
        resolve(PauseApiKeyAction::class)($key, 'spend_velocity', notify: false);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'activated', 'actor_user_id' => $this->ownerOf($this->tenant())->id]);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_stored', 'details' => ['count' => 1]]);
        $this->asOwner($tenant, confirmed: false);

        $props = $this->propsOf('/portal/developer');

        $this->assertSame(['calls' => 2, 'credits' => 0, 'balance' => 500, 'errors' => 1], array_intersect_key($this->arr($props['stats'] ?? null), array_flip(['calls', 'credits', 'balance', 'errors'])));
        $this->assertCount(2, $this->arr($props['recent'] ?? null));
        $activity = collect($this->arr($props['activity'] ?? null));
        $this->assertSame('system', data_get($activity->firstWhere('type', 'key.paused'), 'actor'));
        $this->assertSame('team', data_get($activity->firstWhere('type', 'account.activated'), 'actor'));
        $this->assertNull($activity->firstWhere('type', 'account.records_stored'));
    }

    public function test_every_developer_page_names_the_host_its_contract_lives_on(): void
    {
        config(['platform.host' => 'api.example.test']);
        $this->asOwner($this->tenant());

        foreach (['/portal/developer', '/portal/developer/webhooks'] as $page) {
            $this->get($page)->assertOk()->assertSeeHtml('data-api-host="api.example.test"');
        }
    }

    public function test_the_owner_pauses_resumes_and_changes_the_addresses_of_a_key(): void
    {
        $tenant = $this->tenant();
        [$key] = $this->key($tenant);
        $this->asOwner($tenant);

        $this->portal('POST', "/portal/developer/keys/{$key->public_id}/pause")->assertOk()->assertJsonPath('key.paused_at', fn (?string $at): bool => $at !== null);
        $this->portal('POST', "/portal/developer/keys/{$key->public_id}/resume")->assertOk()->assertJsonPath('key.paused_at', null);
        $this->portal('PATCH', "/portal/developer/keys/{$key->public_id}", ['cidrs' => ['203.0.113.0/24', '198.51.100.7']])->assertOk()
            ->assertJsonPath('key.cidrs', ['203.0.113.0/24', '198.51.100.7']);
        $this->portal('PATCH', "/portal/developer/keys/{$key->public_id}", ['cidrs' => ['not an address']])->assertStatus(422);
        $this->assertTrue(ApiKeyEvent::query()->where('api_key_id', $key->id)->where('event', 'cidrs_changed')->where('actor_user_id', $this->ownerOf($tenant)->id)->exists());

        $this->asOwner($this->tenant())->portal('POST', "/portal/developer/keys/{$key->public_id}/pause")->assertNotFound();
    }

    public function test_the_owner_chooses_which_keys_pause_on_unusual_traffic(): void
    {
        $tenant = $this->tenant();
        $this->asOwner($tenant, confirmed: false)->portal('PUT', '/portal/developer/keys/auto-pause', ['environment' => 'live', 'on' => true])->assertStatus(423);
        $this->asOwner($tenant);
        $this->assertSame(['test' => true, 'live' => false], $this->propsOf('/portal/developer/keys')['autoPause'] ?? null);

        $this->portal('PUT', '/portal/developer/keys/auto-pause', ['environment' => 'live', 'on' => true])->assertOk()->assertJsonPath('auto_pause', ['test' => true, 'live' => true]);
        $this->portal('PUT', '/portal/developer/keys/auto-pause', ['environment' => 'test', 'on' => false])->assertOk()->assertJsonPath('auto_pause', ['test' => false, 'live' => true]);
        $this->portal('PUT', '/portal/developer/keys/auto-pause', ['environment' => 'staging', 'on' => true])->assertStatus(422);

        $this->assertSame(
            [['auto_pause_on', 'live'], ['auto_pause_off', 'test']],
            ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->whereIn('event', ['auto_pause_on', 'auto_pause_off'])->orderBy('id')->get()
                ->map(static fn (ApiTenantEvent $event): array => [$event->event, data_get($event->details, 'environment')])->all(),
        );
    }
}
