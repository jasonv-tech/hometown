<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Override;

/** The customer portal: a pro with no customer profile, or one in pro mode, goes back to the pro portal. */
final class EnsureUserIsClient extends EnsuresTheActiveProfile
{
    #[Override]
    protected function refusal(User $user): ?string
    {
        return match (true) {
            $user->is_contractor === true && $user->is_dual_profile !== true => 'Access denied. This area is for clients only.',
            $user->is_dual_profile === true && $user->active_profile === 'contractor' => 'Switch to your customer profile to open this page.',
            default => null,
        };
    }

    #[Override]
    protected function otherPortal(): string
    {
        return 'portal.contractor';
    }
}
