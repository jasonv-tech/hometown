<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Anomaly;

use App\Actions\Platform\AnomalyDetector;
use App\Mail\Platform\KeyFlaggedMail;
use App\Models\Platform\ApiKeyEvent;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Half or more of at least 100 calls in fifteen minutes refused fires; fewer calls or fewer refusals do not. */
final class AnomalyErrorRatioTest extends TestCase
{
    use AnomalyHelpers;
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_half_refused_out_of_a_hundred_fires(): void
    {
        $now = CarbonImmutable::parse('2026-10-09 15:00:00');
        [$key] = $this->key($this->tenant());

        $this->calls($key, 49, $now->subMinutes(5), status: 403);
        $this->calls($key, 50, $now->subMinutes(5));
        $this->assertSame([], resolve(AnomalyDetector::class)->inspect($key, $now), '99 calls are too few');

        $this->calls($key, 1, $now->subMinutes(1), status: 422);
        $this->assertSame(['error_ratio'], resolve(AnomalyDetector::class)->inspect($key, $now));
        $this->assertSame(['rule' => 'error_ratio', 'requests' => 100, 'refused' => 50, 'ratio' => 0.5], ApiKeyEvent::query()->where('event', 'anomaly')->sole()->details);
    }

    public function test_mostly_good_calls_do_not_fire_and_old_ones_do_not_count(): void
    {
        $now = CarbonImmutable::parse('2026-10-09 15:00:00');
        [$key] = $this->key($this->tenant());

        $this->calls($key, 200, $now->subMinutes(20), status: 500);
        $this->calls($key, 60, $now->subMinutes(5));
        $this->calls($key, 49, $now->subMinutes(5), status: 429);

        $this->assertSame([], resolve(AnomalyDetector::class)->inspect($key, $now));
    }

    public function test_running_out_of_credits_or_into_the_rate_limit_is_not_a_refusal(): void
    {
        $now = CarbonImmutable::parse('2026-10-09 15:00:00');
        [$key] = $this->key($this->tenant());

        $this->calls($key, 60, $now->subMinutes(5), status: 402);
        $this->calls($key, 60, $now->subMinutes(5), status: 429);
        $this->calls($key, 20, $now->subMinutes(5));

        $this->assertSame([], resolve(AnomalyDetector::class)->inspect($key, $now));
    }

    public function test_a_live_key_that_keeps_working_still_emails_its_owner(): void
    {
        Mail::fake();
        $now = CarbonImmutable::parse('2026-10-09 15:00:00');
        [$key] = $this->key($this->tenant());
        $this->calls($key, 100, $now->subMinutes(5), status: 403);

        $this->assertSame(['error_ratio'], resolve(AnomalyDetector::class)->inspect($key, $now));
        $this->assertNull($key->refresh()->paused_at);
        Mail::assertQueued(KeyFlaggedMail::class, fn (KeyFlaggedMail $mail): bool => $mail->reason === 'error_ratio');
    }
}
