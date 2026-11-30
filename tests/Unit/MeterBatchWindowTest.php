<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Platform\MeterBatch;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/** Windows of five minutes aligned to the Unix epoch, and an identifier that names the customer and the window. */
final class MeterBatchWindowTest extends TestCase
{
    public function test_a_moment_falls_in_the_window_that_starts_on_the_five_minute_mark(): void
    {
        config(['platform.billing.meter_batch_minutes' => 5]);

        $this->assertSame('2026-10-11 14:05:00', MeterBatch::windowStart(Date::parse('2026-10-11 14:09:59', 'UTC'))->toDateTimeString());
        $this->assertSame('2026-10-11 14:10:00', MeterBatch::windowStart(Date::parse('2026-10-11 14:10:00', 'UTC'))->toDateTimeString());
        $this->assertSame('2026-10-11 19:05:00', MeterBatch::windowStart(Date::parse('2026-10-11 14:07:00', 'America/Chicago'))->utc()->toDateTimeString());
    }

    public function test_the_identifier_is_fixed_for_a_customer_window_and_first_charge(): void
    {
        $start = Date::parse('2026-10-11 14:05:00', 'UTC');

        $this->assertSame('mb:42:'.$start->getTimestamp().':7', MeterBatch::identifier(42, $start, 7));
        $this->assertSame(MeterBatch::identifier(42, $start, 7), MeterBatch::identifier(42, $start->copy()->setTimezone('America/Chicago'), 7));
    }
}
