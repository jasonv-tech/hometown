<?php

declare(strict_types=1);

namespace App\Actions\Platform\Anomaly;

use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiKeyEvent;

/**
 * A key called from a country it never called from, read from a header the platform's own proxy sets
 * (anomaly.new_country.header); with none configured the rule is off. A key's first country is home.
 */
final class NewCountryRule
{
    public function name(): string
    {
        return 'new_country';
    }

    /** @return array{country: string, previous: string}|null */
    public function check(ApiKey $key, ?string $country): ?array
    {
        if (! config('platform.anomaly.new_country.enabled') || $country === null || preg_match('/^[A-Z]{2}$/', $country) !== 1) {
            return null;
        }

        $previous = $key->last_used_country;
        if ($previous === $country) {
            return null;
        }

        $key->forceFill(['last_used_country' => $country])->save();
        if ($previous === null || $this->seenBefore($key, $country)) {
            return null;
        }

        return ['country' => $country, 'previous' => $previous];
    }

    private function seenBefore(ApiKey $key, string $country): bool
    {
        return ApiKeyEvent::query()->where('api_key_id', $key->id)->where('event', 'new_country')->get(['details'])
            ->contains(static fn (ApiKeyEvent $event): bool => in_array($country, [$event->details['country'] ?? null, $event->details['previous'] ?? null], true));
    }
}
