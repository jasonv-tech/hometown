<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Models\Platform\ApiPublicOpening;

/** Whether the API is open to anyone: platform:open-public decides it once, and the two beta switches follow. */
final class PublicOpening
{
    public function current(): ?ApiPublicOpening
    {
        return ApiPublicOpening::query()->whereNull('closed_at')->latest('opened_at')->first();
    }

    /** Anyone may open a developer account from the portal. */
    public function selfSignup(): bool
    {
        return config()->boolean('platform.self_signup') || $this->current() instanceof ApiPublicOpening;
    }

    /** A live key still needs an IP allowlist, as in the private beta. */
    public function requiresAllowlist(): bool
    {
        return config()->boolean('platform.beta.require_allowlist') && ! $this->current() instanceof ApiPublicOpening;
    }
}
