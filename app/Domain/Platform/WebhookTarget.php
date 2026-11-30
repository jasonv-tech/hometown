<?php

declare(strict_types=1);

namespace App\Domain\Platform;

/** Where a delivery goes: the URL, and the public address its host resolved to, which the request is pinned to. */
final readonly class WebhookTarget
{
    public function __construct(
        public string $url,
        public string $host,
        public int $port,
        public string $address,
    ) {}

    /**
     * The HTTP client options of every request to it: no redirect is followed, and the connection goes to
     * the checked address whatever DNS says by then.
     *
     * @return array{allow_redirects: false, curl: array<int, list<string>>}
     */
    public function httpOptions(): array
    {
        return ['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => [$this->curlResolve()]]];
    }

    /** The value of CURLOPT_RESOLVE that makes the request use the checked address and no other. */
    public function curlResolve(): string
    {
        $bracket = static fn (string $ip): string => str_contains($ip, ':') ? '['.$ip.']' : $ip;

        return $bracket($this->host).":{$this->port}:".$bracket($this->address);
    }
}
