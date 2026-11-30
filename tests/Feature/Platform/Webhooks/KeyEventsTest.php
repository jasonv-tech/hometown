<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Platform\AnomalyDetector;
use App\Http\Middleware\RequireConfirmedPassword;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Platform\Anomaly\AnomalyHelpers;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Rotating a key sends api_key.rotated, and an anomaly sends api_key.suspicious_activity with the rule and whether the key was paused. */
final class KeyEventsTest extends TestCase
{
    use AnomalyHelpers;
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_rotating_in_the_dashboard_sends_api_key_rotated(): void
    {
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant();
        $this->endpoint($tenant, events: ['api_key.rotated']);
        [$key] = $this->key($tenant);
        $this->actingAs($this->ownerOf($tenant))->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);

        $new = $this->postJson("/portal/developer/keys/{$key->public_id}/rotate")->assertCreated()->json('key.id');

        $this->assertSame(['api_key.rotated', $new, $key->public_id], [$this->deliveredAt('type'), $this->deliveredAt('data.object.id'), $this->deliveredAt('data.object.rotated_from')]);
        $this->assertSame($key->public_id, $this->deliveredAt('data.previous.id'));
        $this->assertNotNull($this->deliveredAt('data.previous.expires_at'));
    }

    public function test_an_anomaly_sends_api_key_suspicious_activity(): void
    {
        Mail::fake();
        $this->fakeDns();
        $this->receiver();
        $now = CarbonImmutable::parse('2026-10-09 15:00:00');
        $this->travelTo($now);
        $tenant = $this->tenant(['auto_pause_on_anomaly_live' => true]);
        $this->endpoint($tenant, events: ['api_key.suspicious_activity']);
        [$key] = $this->key($tenant);
        $this->calls($key, 60, $now->subMinutes(5), credits: 10);

        resolve(AnomalyDetector::class)->inspect($key, $now);

        $this->assertSame(['api_key.suspicious_activity', $key->public_id], [$this->deliveredAt('type'), $this->deliveredAt('data.object.id')]);
        $this->assertSame(['spend_velocity', true], [$this->deliveredAt('data.anomaly.rule'), $this->deliveredAt('data.anomaly.paused')]);
        $this->assertNotNull($this->deliveredAt('data.object.paused_at'));
    }
}
