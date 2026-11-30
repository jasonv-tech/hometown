<?php

declare(strict_types=1);

return [
    // v1/* is the Estimate API on its own host: the documentation site's "try it" calls it from the browser.
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'v1/*'],
    'allowed_methods' => ['*'],
    // With credentials enabled, origins must be explicit (no wildcard).
    'allowed_origins' => array_values(array_filter(array_map(
        static fn (mixed $origin): string => trim((string) $origin),
        [...explode(',', (string) env('CORS_ALLOWED_ORIGINS', env('APP_URL', 'http://localhost'))), env('DOCS_ORIGIN', 'https://developers.wfskills.com')]
    ), static fn (string $v): bool => $v !== '')),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => ['X-Request-Id', 'Hometown-Version', 'RateLimit-Policy', 'RateLimit', 'Retry-After', 'X-Credits-Used', 'X-Credits-Remaining', 'Idempotent-Replayed'],
    'max_age' => 0,
    // Enable credentials for cookie-based auth (web dashboard)
    // Mobile apps use Bearer tokens and don't need this
    'supports_credentials' => true,
];
