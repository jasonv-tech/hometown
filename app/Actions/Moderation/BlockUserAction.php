<?php

declare(strict_types=1);

namespace App\Actions\Moderation;

use App\Models\Moderation\UserStrike;
use App\Models\Moderation\UserSuspension;
use App\Models\User;

/** Permanent block. Convenience wrapper around suspendUser with no expiry. */
final readonly class BlockUserAction
{
    public function __construct(
        private SuspendUserAction $suspendUserAction,
    ) {}

    /**
     * Permanent block. Convenience wrapper around suspendUser with no expiry.
     */
    public function execute(User $user, string $reason, ?UserStrike $triggerStrike = null): UserSuspension
    {
        return $this->suspendUserAction->execute($user, $reason, null, $triggerStrike);
    }
}
