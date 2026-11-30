<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/** An account's test keys make up to the daily cap together; the next one is refused until the day turns, and accounts never share it. */
final class TestKeysShareADailyAllowanceTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        config(['platform.limits.sandbox_daily_cap' => 3]);
    }

    public function test_the_estimate_past_the_cap_is_refused_and_the_next_day_starts_over(): void
    {
        $tenant = $this->tenant();
        $other = $this->tenant();
        $this->assertTrue($tenant->takeTestEstimate());
        $this->assertTrue($tenant->takeTestEstimate());
        $this->assertTrue($tenant->takeTestEstimate());

        $this->assertTrue($other->takeTestEstimate());
        $this->assertSame(3, $tenant->testEstimatesToday());
        $this->assertSame(1, $other->testEstimatesToday());
        $this->assertFalse($tenant->takeTestEstimate(), 'the fourth test estimate of the day went through');

        $this->assertSame(3, $tenant->testEstimatesToday(), 'a refused call never shows past the cap');
        $this->travel(1)->days();
        $this->assertSame(0, $tenant->testEstimatesToday());
    }
}
