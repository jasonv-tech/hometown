<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);
        Vite::useCspNonce($nonce);

        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(self), interest-cohort=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];

        if (app()->environment('production')) {
            $headers['Strict-Transport-Security'] = 'max-age=63072000; includeSubDomains; preload';
        }

        $csp = $this->buildCsp($nonce);
        $cspHeader = config('security.csp_enforced', false)
            ? 'Content-Security-Policy'
            : 'Content-Security-Policy-Report-Only';
        $headers[$cspHeader] = $csp;

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function buildCsp(string $nonce): string
    {
        // Self-hosted CDN allow-list. Bunny.net serves Geist + General Sans + Geist Mono CSS @import; the font files
        // themselves come from the same origin. More in docs/internal/audit/SecurityHeaders.md.
        $fontHosts = 'https://fonts.bunny.net https://fonts.gstatic.com https://fonts.googleapis.com';

        $scriptSrc = "'self' 'nonce-{$nonce}'";
        $styleSrc = "'self' 'unsafe-inline' {$fontHosts}";
        $imgSrc = "'self' data: blob: https:";
        $fontSrc = "'self' data: {$fontHosts}";
        $connectSrc = "'self'";

        if (app()->environment('local')) {
            $connectSrc .= ' ws: wss: http://localhost:* http://127.0.0.1:*';
            $scriptSrc .= ' http://localhost:* http://127.0.0.1:*';
            $styleSrc .= ' http://localhost:* http://127.0.0.1:*';
        }

        $directives = [
            "default-src 'self'",
            "script-src {$scriptSrc}",
            "script-src-elem {$scriptSrc}",
            "style-src {$styleSrc}",
            "style-src-elem {$styleSrc}",
            "img-src {$imgSrc}",
            "font-src {$fontSrc}",
            "connect-src {$connectSrc}",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
            "worker-src 'self' blob:",
            // `upgrade-insecure-requests` is silently ignored when CSP is delivered as
            // report-only (per spec). Only emit it when the policy is enforced.
            ...(config('security.csp_enforced', false) ? ['upgrade-insecure-requests'] : []),
            'report-uri /csp-report',
        ];

        return implode('; ', $directives);
    }
}
