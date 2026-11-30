<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route;
use Override;

/**
 * "throttle:N,M" with a count for each route. Laravel keys the count by the account, or by the IP for a guest, and
 * nothing else, so every route with its own "throttle:N,M" shared one count. More in
 * docs/internal/audit/ThrottleRequestsPerRoute.md.
 */
final class ThrottleRequestsPerRoute extends ThrottleRequests
{
    #[Override]
    protected function resolveRequestSignature($request): string
    {
        $route = $request->route();
        $which = $route instanceof Route ? ($route->getName() ?? implode('|', array_filter($route->methods(), is_string(...))).' '.$route->uri()) : '';

        return sha1(parent::resolveRequestSignature($request).'|'.$which);
    }
}
