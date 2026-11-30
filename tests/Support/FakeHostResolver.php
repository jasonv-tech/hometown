<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\Services\HostResolverContract;
use Override;

/** A DNS that answers from a map; a host not in it does not resolve. */
final readonly class FakeHostResolver implements HostResolverContract
{
    /** @param array<string, list<string>> $hosts */
    public function __construct(private array $hosts) {}

    /** @return list<string> */
    #[Override]
    public function addresses(string $host): array
    {
        return $this->hosts[$host] ?? [];
    }
}
