<?php

declare(strict_types=1);

namespace App\Services\Net;

use App\Contracts\Services\HostResolverContract;
use Override;

/** Asks the system resolver for A and AAAA records. */
final class DnsHostResolver implements HostResolverContract
{
    #[Override]
    public function addresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if ($records === false) {
            return [];
        }

        $addresses = [];
        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($address) && $address !== '') {
                $addresses[] = $address;
            }
        }

        return array_values(array_unique($addresses));
    }
}
