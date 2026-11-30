<?php

declare(strict_types=1);

namespace App\Support;

/** What a client referral gives: free days for the friend who joins, and days for the client who shared, up to a limit. */
final class ReferralTerms
{
    public const int REFERRED_FREE_DAYS = 30;

    public const int REFERRER_REWARD_DAYS = 15;

    public const int REFERRER_MAX_REWARDS = 6;
}
