<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use App\Support\LaravelClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OTPHP\TOTP;
use Tests\TestCase;

/** A code is good for the step before, the current one and the next, and never twice. */
final class TotpCodeWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_step_on_each_side_works_and_two_steps_away_does_not(): void
    {
        [$user, $totp] = $this->enrolled();

        foreach ([-30 => true, 30 => true, -60 => false, 60 => false] as $offset => $works) {
            $this->travelTo(now()->addMinutes(5));
            $code = $totp->at(max(0, now()->getTimestamp() + $offset));
            $this->assertSame($works, resolve(TwoFactorService::class)->verify($user->refresh(), $code), "offset {$offset}");
        }
    }

    public function test_a_code_that_signed_in_cannot_sign_in_again(): void
    {
        [$user, $totp] = $this->enrolled();
        $this->travelTo(now()->addMinutes(5));
        $code = $totp->at(max(0, now()->getTimestamp()));

        $this->assertTrue(resolve(TwoFactorService::class)->verify($user->refresh(), $code));
        $this->assertFalse(resolve(TwoFactorService::class)->verify($user->refresh(), $code));
        $this->assertFalse(resolve(TwoFactorService::class)->verify($user->refresh(), $totp->at(max(0, now()->getTimestamp() - 30))));
    }

    public function test_a_step_is_thirty_seconds(): void
    {
        $this->assertSame(0, TwoFactorService::step(29));
        $this->assertSame(1, TwoFactorService::step(30));
        $this->assertSame(2, TwoFactorService::step(89));
    }

    /** @return array{User, TOTP} */
    private function enrolled(): array
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $setup = resolve(TwoFactorService::class)->begin($user);
        $totp = TOTP::createFromSecret($setup['secret'], new LaravelClock);
        $this->assertNotNull(resolve(TwoFactorService::class)->confirm($user->refresh(), $totp->now()));

        return [$user, $totp];
    }
}
