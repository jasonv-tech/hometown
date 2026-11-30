<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Anomaly;

use App\Actions\Platform\AnomalyDetector;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiKeyEvent;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** 600 credits in an hour against a usual hour of 80 at the 95th percentile fires; 400 does not. */
final class AnomalySpendVelocityTest extends TestCase
{
    use AnomalyHelpers;
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_six_hundred_credits_in_an_hour_fires_and_four_hundred_does_not(): void
    {
        Mail::fake();
        $now = CarbonImmutable::parse('2026-10-09 15:00:00');
        $this->travelTo($now);
        [$key] = $this->key($this->tenant());
        // A week of hours: most quiet, one in twelve at 80 credits, so the 95th percentile is 80.
        for ($hour = 2; $hour <= 168; $hour++) {
            if ($hour % 12 === 0) {
                $this->calls($key, 8, $now->subHours($hour), credits: 10);
            }
        }

        $this->calls($key, 40, $now->subMinutes(30), credits: 10);
        $this->assertSame([], resolve(AnomalyDetector::class)->inspect($key, $now));

        $this->calls($key, 20, $now->subMinutes(10), credits: 10);
        $this->assertSame(['spend_velocity'], resolve(AnomalyDetector::class)->inspect($key, $now));

        $event = ApiKeyEvent::query()->where('event', 'anomaly')->sole();
        $this->assertSame(['rule' => 'spend_velocity', 'credits' => 600, 'p95' => 80, 'window_minutes' => 60], $event->details);
    }

    public function test_it_fires_once_an_hour_and_a_live_key_is_not_paused_unless_the_account_says_so(): void
    {
        Mail::fake();
        $now = CarbonImmutable::parse('2026-10-09 15:00:00');
        $this->travelTo($now);
        $tenant = $this->tenant();
        [$live] = $this->key($tenant, ApiKeyEnvironment::Live);
        $this->calls($live, 60, $now->subMinutes(5), credits: 10);

        $this->assertSame(['spend_velocity'], resolve(AnomalyDetector::class)->inspect($live, $now));
        $this->assertSame([], resolve(AnomalyDetector::class)->inspect($live, $now->addMinutes(30)));
        $this->assertNull($live->refresh()->paused_at);

        $tenant->forceFill(['auto_pause_on_anomaly_live' => true])->save();
        // Over five times the hour it spent before, which is now its usual hour.
        $this->calls($live, 320, $now->addMinutes(55), credits: 10);
        $this->assertSame(['spend_velocity'], resolve(AnomalyDetector::class)->inspect($live->refresh(), $now->addMinutes(61)));
        $this->assertNotNull($live->refresh()->paused_at);
    }
}
