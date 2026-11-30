<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The accounts Google Play's pre-launch report signs up with on every Android build it tests: a first and last name
 * run together, a dot and five digits, at gmail.com ("janedoe.48213@gmail.com"). They sign in once, the day the
 * build goes up, and never come back, so they are left out of the numbers from the moment they sign up.
 */
final class PlayTestRobot
{
    public static function is(?string $email): bool
    {
        return preg_match('/^[a-z]+\.\d{5}@gmail\.com$/', strtolower(trim((string) $email))) === 1;
    }
}
