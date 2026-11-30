<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Http;

use Hometown\Estimator\Exception\ConnectionException;

/** Sends with ext-curl, following no redirects. */
final class CurlSender implements Sender
{
    public function send(HttpRequest $request): HttpResponse
    {
        $handle = curl_init();
        if ($handle === false) {
            throw new ConnectionException('ext-curl could not start a request.');
        }

        $headers = array_map(
            static fn(string $name, string $value): string => "{$name}: {$value}",
            array_keys($request->headers),
            $request->headers,
        );
        curl_setopt_array($handle, [
            CURLOPT_URL => $request->url,
            CURLOPT_CUSTOMREQUEST => $request->method,
            // An empty Expect stops curl from waiting on 100 Continue before sending a large body.
            CURLOPT_HTTPHEADER => [...$headers, 'Expect:'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => max(1, (int) ceil($request->timeout * 1000)),
            // Below one second, curl's signal-based timer would fail at once on some builds.
            CURLOPT_NOSIGNAL => true,
        ]);
        if ($request->body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $request->body);
        }

        $raw = curl_exec($handle);
        if (! is_string($raw)) {
            $timedOut = curl_errno($handle) === CURLE_OPERATION_TIMEDOUT;
            $reason = $timedOut ? sprintf('timed out after %g seconds', $request->timeout) : 'failed: '.curl_error($handle);

            throw new ConnectionException("The request to {$request->url} {$reason}.");
        }

        $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);

        return new HttpResponse(
            curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
            $this->headers(substr($raw, 0, $headerSize)),
            substr($raw, $headerSize),
        );
    }

    /** @return array<string, string> the last header block, names in lower case */
    private function headers(string $block): array
    {
        $headers = [];
        foreach (explode("\r\n", $block) as $line) {
            $pair = explode(':', $line, 2);
            if (count($pair) === 2) {
                $headers[strtolower(trim($pair[0]))] = trim($pair[1]);
            } elseif (str_starts_with($line, 'HTTP/')) {
                $headers = [];
            }
        }

        return $headers;
    }
}
