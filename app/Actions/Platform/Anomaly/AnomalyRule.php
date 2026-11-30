<?php

declare(strict_types=1);

namespace App\Actions\Platform\Anomaly;

use App\Models\Platform\ApiKey;
use Carbon\CarbonImmutable;

/** One way a key's traffic can look wrong. check() returns what it saw when it fires, null when not. */
interface AnomalyRule
{
    public function name(): string;

    /** Minutes before the same rule may fire again for the same key. */
    public function quietMinutes(): int;

    /** @return array<string, int|float|string>|null */
    public function check(ApiKey $key, CarbonImmutable $now): ?array;
}
