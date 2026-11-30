<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Support\QuietHours;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * No alerts at night. The window is 21:00-08:00 in the RECEIVER's local time and wraps past midnight, where a naive
 * `start <= now <= end` check gets it exactly backwards.
 */
final class QuietHoursTest extends TestCase
{
    public function test_late_evening_is_quiet(): void
    {
        $this->assertTrue($this->user()->isQuietAt($this->chicago('2026-08-07 21:00')));
        $this->assertTrue($this->user()->isQuietAt($this->chicago('2026-08-07 23:59')));
    }

    public function test_after_midnight_is_still_the_same_window(): void
    {
        // The wrap: 02:00 is past `start` in clock terms but inside the window.
        $this->assertTrue($this->user()->isQuietAt($this->chicago('2026-08-08 02:00')));
        $this->assertTrue($this->user()->isQuietAt($this->chicago('2026-08-08 07:59')));
    }

    public function test_the_working_day_is_not_quiet(): void
    {
        $this->assertFalse($this->user()->isQuietAt($this->chicago('2026-08-07 08:00')));
        $this->assertFalse($this->user()->isQuietAt($this->chicago('2026-08-07 13:00')));
        $this->assertFalse($this->user()->isQuietAt($this->chicago('2026-08-07 20:59')));
    }

    public function test_it_is_the_receivers_local_time_not_the_servers(): void
    {
        // One instant: 23:30 in New York, still 20:30 in Los Angeles.
        $instant = CarbonImmutable::parse('2026-08-07 23:30', 'America/New_York');
        $this->assertTrue($this->user('America/New_York')->isQuietAt($instant));
        $this->assertFalse($this->user('America/Los_Angeles')->isQuietAt($instant));
    }

    public function test_a_user_who_switched_it_off_is_never_quiet(): void
    {
        $off = $this->user(enabled: false);
        $this->assertFalse($off->isQuietAt($this->chicago('2026-08-08 03:00')));
        $this->assertSame(0, $off->quietHoldSeconds($this->chicago('2026-08-08 03:00')));
    }

    public function test_an_evening_alert_is_held_until_the_next_morning(): void
    {
        $at = $this->chicago('2026-08-07 22:00');
        $opening = $this->user()->quietOpensAt($at);

        $this->assertInstanceOf(CarbonImmutable::class, $opening);
        $this->assertSame(
            '2026-08-08 08:00',
            $opening->setTimezone('America/Chicago')->format('Y-m-d H:i'),
        );
        // 10 hours, in seconds.
        $this->assertSame(10 * 3600, $this->user()->quietHoldSeconds($at));
    }

    public function test_an_after_midnight_alert_opens_the_same_morning(): void
    {
        $at = $this->chicago('2026-08-08 03:00');
        $opening = $this->user()->quietOpensAt($at);
        $this->assertInstanceOf(CarbonImmutable::class, $opening);

        $this->assertSame(
            '2026-08-08 08:00',
            $opening->setTimezone('America/Chicago')->format('Y-m-d H:i'),
        );
        $this->assertSame(5 * 3600, $this->user()->quietHoldSeconds($at));
    }

    public function test_nothing_is_held_outside_the_window(): void
    {
        $at = $this->chicago('2026-08-07 10:00');
        $this->assertNull($this->user()->quietOpensAt($at));
        $this->assertSame(0, $this->user()->quietHoldSeconds($at));
    }

    public function test_a_custom_window_that_does_not_wrap_still_works(): void
    {
        $user = $this->user();
        // A siesta from one to three in the afternoon
        $user->quiet_start = 13 * 60;
        $user->quiet_end = 15 * 60;

        $this->assertTrue($user->isQuietAt($this->chicago('2026-08-07 14:00')));
        $this->assertFalse($user->isQuietAt($this->chicago('2026-08-07 12:59')));
        $this->assertFalse($user->isQuietAt($this->chicago('2026-08-07 15:00')));
        $this->assertFalse($user->isQuietAt($this->chicago('2026-08-07 23:00')));
    }

    /**
     * A text to someone with no account waits for 8:00 where the business is. On
     * the night the clocks fall back, midnight plus 480 minutes was 7:00, and a
     * hold rounded down let it out a second early.
     */
    public function test_a_guest_text_waits_for_eight_even_the_night_the_clocks_change(): void
    {
        $this->assertSame(11 * 3600, QuietHours::holdSecondsForAGuest($this->chicago('2026-08-07 21:00')));
        $this->assertSame(0, QuietHours::holdSecondsForAGuest($this->chicago('2026-08-07 12:00')));
        // 2:00 CDT becomes 1:00 CST: from 3:00 CST, 8:00 is five hours away.
        $this->assertSame(5 * 3600, QuietHours::holdSecondsForAGuest($this->chicago('2026-11-01 03:00')));
        $this->assertSame(1, QuietHours::holdSecondsForAGuest(CarbonImmutable::parse('2026-08-07 07:59:59.200', 'America/Chicago')));
    }

    /** An account's window was still counted by adding minutes: the night the clocks fall back, it opened at 7:00. */
    public function test_an_account_waits_for_eight_the_night_the_clocks_change_too(): void
    {
        $this->assertSame(5 * 3600, $this->user()->quietHoldSeconds($this->chicago('2026-11-01 03:00')));
        $this->assertSame('2026-11-01 08:00', $this->user()->quietOpensAt($this->chicago('2026-11-01 03:00'))?->setTimezone('America/Chicago')->format('Y-m-d H:i'));
        $this->assertSame(1, $this->user()->quietHoldSeconds(CarbonImmutable::parse('2026-08-07 07:59:59.200', 'America/Chicago')));
    }

    private function user(string $tz = 'America/Chicago', bool $enabled = true): User
    {
        $user = new User;
        $user->timezone = $tz;
        $user->quiet_hours_enabled = $enabled;
        $user->quiet_start = QuietHours::DEFAULT_START;
        $user->quiet_end = QuietHours::DEFAULT_END;

        return $user;
    }

    /** 03:00 in Chicago is 08:00 or 09:00 UTC depending on DST. */
    private function chicago(string $local): CarbonImmutable
    {
        return CarbonImmutable::parse($local, 'America/Chicago');
    }
}
