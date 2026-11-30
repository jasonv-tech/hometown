<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\JobReferral;
use App\Models\User;

class JobReferralPolicy
{
    public function accept(User $user, JobReferral $referral): bool
    {
        return $user->id !== $referral->from_user_id
            && $user->is_contractor === true
            && $referral->isOpen();
    }

    public function cancel(User $user, JobReferral $referral): bool
    {
        return $user->id === $referral->from_user_id
            && $referral->status === JobReferral::STATUS_OPEN;
    }
}
