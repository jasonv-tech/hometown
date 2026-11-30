<?php

declare(strict_types=1);

namespace App\Contracts\Entitlements;

use Illuminate\Database\Eloquent\Model;

/** The one answer to "may this subject use this feature", for the app, the portal and the API. */
interface EntitlementResolverContract
{
    public function has(Model $subject, string $feature): bool;

    /** @return list<string> every feature the subject may use now, free keys included */
    public function featuresFor(Model $subject): array;

    /** @return list<string> what the subject's plan gives, before the team's per-feature switches */
    public function planFeaturesFor(Model $subject): array;
}
