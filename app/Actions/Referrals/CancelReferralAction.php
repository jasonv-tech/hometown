<?php

declare(strict_types=1);

namespace App\Actions\Referrals;

use App\Exceptions\Domain\DomainException;
use App\Models\JobReferral;

final class CancelReferralAction
{
    public function execute(JobReferral $referral): JobReferral
    {
        if ($referral->status !== JobReferral::STATUS_OPEN) {
            throw new DomainException('Only open referrals can be cancelled.');
        }

        $referral->update(['status' => JobReferral::STATUS_CANCELLED]);

        return $referral->refresh();
    }
}
