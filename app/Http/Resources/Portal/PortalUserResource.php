<?php

declare(strict_types=1);

namespace App\Http\Resources\Portal;

use App\Models\User;

/**
 * The signed-in user as a portal page receives it: what the shell shows and nothing else, so no hash, token
 * or billing field reaches the page's HTML.
 */
final class PortalUserResource
{
    /** @return array<string, mixed> */
    public static function of(User $user): array
    {
        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'email_verified' => $user->email_verified_at !== null,
            'language' => $user->language,
            'timezone' => $user->timezone,
            'country' => $user->country,
            'is_contractor' => (bool) $user->is_contractor,
            'active_profile' => $user->active_profile,
            'profile_picture' => $user->avatar_url,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    /**
     * What the Blade-rendered pages read besides the shell: the phone for the account forms, the verification for the
     * banner, and the pro's review states. Null for a visitor who is not signed in.
     *
     * @return array<string, mixed>|null
     */
    public static function forPage(?User $user): ?array
    {
        return $user instanceof User ? [
            ...self::of($user),
            'phone' => $user->phone,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'can_switch_profiles' => $user->mayUseBothProfiles(),
            'contractor_status' => $user->contractor_status,
            'contractor_verification_status' => $user->contractor_verification_status,
        ] : null;
    }
}
