<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;
use App\Support\PlayTestRobot;

/**
 * Keeps the legacy `contractor_status` column in sync with the new split (`contractor_account_status` +
 * `contractor_verification_status`) so old admin code, third-party scripts, and unmigrated frontend pieces continue to
 * behave correctly while the column is retired. More in docs/internal/audit/UserObserver.md.
 */
final class UserObserver
{
    /** Google's pre-launch robots never count as signups, so they are marked the moment they sign up. */
    public function creating(User $user): void
    {
        if ($user->left_out_of_numbers === null && PlayTestRobot::is($user->email)) {
            $user->left_out_of_numbers = 'robot';
        }
    }

    public function saving(User $user): void
    {
        if (($user->is_contractor !== true)) {
            return;
        }

        // Only sync when the new fields actually drive the row, if both are null (very old rows pre-backfill), leave
        // legacy alone.
        $accountStatus = $user->contractor_account_status;
        $verificationStatus = $user->contractor_verification_status;

        if ($accountStatus === null && $verificationStatus === null) {
            return;
        }

        $legacy = match (true) {
            $accountStatus === User::CONTRACTOR_ACCOUNT_STATUS_SUSPENDED,
            $verificationStatus === User::CONTRACTOR_VERIFICATION_STATUS_REJECTED => User::CONTRACTOR_STATUS_REJECTED,
            $verificationStatus === User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED => User::CONTRACTOR_STATUS_APPROVED,
            default => User::CONTRACTOR_STATUS_PENDING,
        };

        if ($user->contractor_status !== $legacy) {
            $user->contractor_status = $legacy;
        }
    }
}
