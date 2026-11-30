<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Override;

/** The pro portal: a customer, or a dual account in customer mode, goes back to the customer portal. */
final class EnsureUserIsContractor extends EnsuresTheActiveProfile
{
    #[Override]
    protected function refusal(User $user): ?string
    {
        return match (true) {
            $user->is_contractor !== true => 'Access denied. This area is for contractors only.',
            $user->is_dual_profile === true && $user->active_profile === 'client' => 'Switch to contractor profile to access this area.',
            default => null,
        };
    }

    #[Override]
    protected function otherPortal(): string
    {
        return 'portal.client';
    }
}
