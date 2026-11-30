<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\User;

/** Where signing in or out lands: a page of ours the visitor asked for, or the portal of their profile. */
final class ReturnTo
{
    /** Only pages of ours that a signed-in person goes back to; anything else is dropped. */
    private const array ALLOWED = [
        '/portal/chat',
        '/portal/client',
        '/portal/contractor',
        '/portal/developer',
        '/portal/account',
        '/verify-email',
        '/hub/invite/',
        // The link in the verification email, opened after logging in.
        '/email/verify/',
        // An app's consent screen, so signing in returns the pro to it.
        '/oauth/authorize',
    ];

    public static function safe(mixed $url): ?string
    {
        if (! is_string($url) || ! str_starts_with($url, '/')) {
            return null;
        }

        return array_any(self::ALLOWED, static fn (string $prefix): bool => str_starts_with($url, $prefix)) ? $url : null;
    }

    /** The portal of the profile the account works in. */
    public static function portalOf(User $user): string
    {
        if ($user->active_profile === 'developer' && $user->is_contractor !== true) {
            return '/portal/developer';
        }

        if ($user->is_dual_profile === true) {
            return $user->active_profile === 'contractor' ? '/portal/contractor' : '/portal/client';
        }

        return $user->is_contractor === true ? '/portal/contractor' : '/portal/client';
    }

    /** Someone already signed in who opens the sign-in page: the team's dashboard, or their portal. */
    public static function homeOf(User $user): string
    {
        if ($user->isAdmin()) {
            return '/dashboard';
        }

        return match ($user->active_profile ?? ($user->is_contractor === true ? 'contractor' : 'client')) {
            'contractor' => '/portal/contractor',
            'developer' => '/portal/developer',
            default => '/portal/client',
        };
    }
}
