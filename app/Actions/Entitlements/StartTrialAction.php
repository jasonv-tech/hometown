<?php

declare(strict_types=1);

namespace App\Actions\Entitlements;

use App\Enums\Entitlements\EntitlementSource;
use App\Models\User;

/** The seven-day Workforce trial, started on the web: once per account, whatever happened since. */
final readonly class StartTrialAction
{
    public function __construct(private EntitlementWriter $rights) {}

    /** False when this account already had its trial. */
    public function execute(User $user): bool
    {
        $days = config()->integer('capabilities.trial_days');

        return $this->rights->grantOnce($user, 'bundle.workforce', EntitlementSource::Trial, 'trial:'.$user->id, now()->addDays($days));
    }
}
