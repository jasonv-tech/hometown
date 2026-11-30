<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi;

use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiCaller;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** /v1/customers and /v1/records belong to the Records add-on: without it they answer 403 scope_missing and say so. */
final class RequireRecordsAddon
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (ApiCaller::tenantOrNull()?->records_addon !== true) {
            throw Problem::make('scope_missing', 'This operation is part of the Records add-on, which is off for this account. Once it is on, keys with every other scope gain the Records scopes.', 'scope');
        }

        return $next($request);
    }
}
