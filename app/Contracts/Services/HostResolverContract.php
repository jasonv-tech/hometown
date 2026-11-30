<?php

declare(strict_types=1);

namespace App\Contracts\Services;

/** The addresses a host name resolves to, IPv4 and IPv6, read from DNS at the time of the call. */
interface HostResolverContract
{
    /** @return list<string> empty when the name does not resolve */
    public function addresses(string $host): array;
}
