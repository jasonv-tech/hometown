<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Anomaly;

use App\Actions\Platform\AnomalyDetector;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Between 01:00 and 05:00 in the account's time zone, 200 calls and ten times a usual night fires. */
final class AnomalyNightBurstTest extends TestCase
{
    use AnomalyHelpers;
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_a_night_ten_times_the_usual_fires_in_the_accounts_time_zone(): void
    {
        // 03:00 in Chicago is 08:00 UTC.
        $now = CarbonImmutable::parse('2026-10-09 08:00:00', 'UTC');
        [$key] = $this->key($this->tenant(['timezone' => 'America/Chicago']));
        for ($night = 1; $night <= 7; $night++) {
            $this->calls($key, 20, $now->subDays($night)->subHour());
        }

        $this->calls($key, 199, $now->subMinutes(90));
        $this->assertSame([], resolve(AnomalyDetector::class)->inspect($key, $now), '199 calls are too few');
        $this->calls($key, 2, $now->subMinutes(10));
        $this->assertSame(['night_burst'], resolve(AnomalyDetector::class)->inspect($key, $now));
    }

    public function test_the_same_calls_by_day_or_on_a_busy_key_do_not_fire(): void
    {
        $day = CarbonImmutable::parse('2026-10-09 18:00:00', 'UTC');
        [$key] = $this->key($this->tenant(['timezone' => 'America/Chicago']));
        $this->calls($key, 300, $day->subMinutes(30));
        $this->assertSame([], resolve(AnomalyDetector::class)->inspect($key, $day), 'one in the afternoon in Chicago');

        $night = CarbonImmutable::parse('2026-10-10 08:00:00', 'UTC');
        [$busy] = $this->key($this->tenant(['timezone' => 'America/Chicago']));
        for ($n = 1; $n <= 7; $n++) {
            $this->calls($busy, 40, $night->subDays($n)->subHour());
        }

        $this->calls($busy, 300, $night->subMinutes(30));
        $this->assertSame([], resolve(AnomalyDetector::class)->inspect($busy, $night), '300 is under ten times a usual 40');
    }
}
