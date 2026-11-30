<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\User;
use App\Services\App\JobShowcase;

/**
 * What the public site's header and footer need to know: whether the visitor
 * is signed in, where their dashboard is, and whether the wall of finished
 * work has enough on it to link to.
 */
final class SiteNav
{
    /** @return array{authenticated: bool, show_work: bool, dashboard_url?: string} */
    public static function for(?User $user): array
    {
        $showWork = resolve(JobShowcase::class)->wallHasWork();
        if (! $user instanceof User) {
            return ['authenticated' => false, 'show_work' => $showWork];
        }

        $profile = $user->active_profile ?? ($user->is_contractor === true ? 'contractor' : 'client');

        return [
            'authenticated' => true,
            'show_work' => $showWork,
            'dashboard_url' => match (true) {
                $user->isAdmin() => '/dashboard',
                $profile === 'contractor' => '/portal/contractor',
                default => '/portal/client',
            },
        ];
    }
}
