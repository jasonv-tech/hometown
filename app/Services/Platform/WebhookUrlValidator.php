<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Contracts\Services\HostResolverContract;
use App\Domain\Platform\WebhookTarget;
use App\Domain\Platform\WebhookUrlRejected;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * A webhook URL must be HTTPS and every address its host resolves to must be public, so a delivery can
 * never reach Hometown's own network (OWASP API7). The check runs when the URL is saved and again before
 * each delivery, and the delivery is pinned to the address checked, so a DNS change in between cannot redirect it.
 */
final readonly class WebhookUrlValidator
{
    /** Ranges Symfony's private list leaves out: protocol assignments, multicast, NAT64, 6to4, Teredo and documentation. */
    private const array NOT_PUBLIC = ['192.0.0.0/24', '224.0.0.0/4', '64:ff9b::/96', '64:ff9b:1::/48', '2002::/16', '2001::/32', '2001:db8::/32', 'ff00::/8', '::/128'];

    private const array LOCAL_SUFFIXES = ['localhost', '.localhost', '.local', '.internal', '.home.arpa'];

    public function __construct(private HostResolverContract $resolver) {}

    /** @throws WebhookUrlRejected */
    public function check(string $url): WebhookTarget
    {
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw new WebhookUrlRejected('The URL is not a full address like https://example.com/hooks.');
        }

        $loopback = $this->loopback($url, $parts);
        if ($loopback instanceof WebhookTarget) {
            return $loopback;
        }

        $port = $this->shape($parts);
        $host = strtolower(trim($parts['host'], '[]'));

        return new WebhookTarget($url, $host, $port, $this->publicAddress($host));
    }

    public function isPublic(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP) === false || IpUtils::isPrivateIp($address) || IpUtils::checkIp($address, self::NOT_PUBLIC)) {
            return false;
        }

        $own = config('platform.webhooks.egress_ip');

        return ! is_string($own) || $own === '' || $address !== $own;
    }

    /**
     * HTTPS, no credentials or fragment, and a port that is 443 or not a system port.
     *
     * @param  array{scheme: string, host: string, port?: int<0, 65535>, user?: string, pass?: string, path?: string, query?: string, fragment?: string}  $parts
     * @return int the port
     *
     * @throws WebhookUrlRejected
     */
    private function shape(array $parts): int
    {
        if (strtolower($parts['scheme']) !== 'https') {
            throw new WebhookUrlRejected('The URL must use HTTPS.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new WebhookUrlRejected('The URL must not carry a user name or password. Verify deliveries with the signature instead.');
        }

        if (isset($parts['fragment'])) {
            throw new WebhookUrlRejected('The URL must not have a fragment (#).');
        }

        $port = $parts['port'] ?? 443;
        if ($port !== 443 && $port < 1024) {
            throw new WebhookUrlRejected("The URL must use port 443 or a port from 1024 to 65535, not {$port}.");
        }

        return $port;
    }

    /**
     * The address a delivery is pinned to: the first the host resolves to, once every one is public.
     *
     * @throws WebhookUrlRejected
     */
    private function publicAddress(string $host): string
    {
        $this->refuseLocalName($host);
        $literal = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $addresses = $literal ? [$host] : $this->resolver->addresses($host);
        if ($addresses === []) {
            throw new WebhookUrlRejected("{$host} does not resolve. Check the host name, or wait for its DNS record to publish.");
        }

        foreach ($addresses as $address) {
            if (! $this->isPublic($address)) {
                throw new WebhookUrlRejected($literal ? "{$address} is not a public address." : "{$host} resolves to {$address}, which is not a public address.");
            }
        }

        return $addresses[0];
    }

    /** @throws WebhookUrlRejected */
    private function refuseLocalName(string $host): void
    {
        foreach (self::LOCAL_SUFFIXES as $suffix) {
            if ($host === ltrim($suffix, '.') || str_ends_with($host, $suffix)) {
                throw new WebhookUrlRejected("{$host} is a local name. Use a host that resolves to a public address.");
            }
        }
    }

    /**
     * The local walk's receiver on this machine, when platform.webhooks.allow_loopback is on in local or testing.
     *
     * @param  array{scheme: string, host: string, port?: int<0, 65535>, user?: string, pass?: string, path?: string, query?: string, fragment?: string}  $parts
     */
    private function loopback(string $url, array $parts): ?WebhookTarget
    {
        $host = strtolower(trim($parts['host'], '[]'));
        if (! config('platform.webhooks.allow_loopback') || ! app()->environment(['local', 'testing']) || ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            return null;
        }

        return new WebhookTarget($url, $host, $parts['port'] ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80), $host === '::1' ? '::1' : '127.0.0.1');
    }
}
