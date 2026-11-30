<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi;

use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiCaller;
use App\Support\Typed;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hometown-Version: a request may name the version it was written for; one the API
 * does not know is refused. Every answer says the version it was given in.
 */
final class NegotiateVersion
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $version = Typed::string(ApiCaller::tenant()->api_version?->format('Y-m-d') ?? config('platform.current_version'));
        $asked = $request->header('Hometown-Version');
        if ($asked !== null && $asked !== $version) {
            throw Problem::make('invalid_request', "Hometown-Version {$asked} is not a version of this API. Use {$version}.", 'Hometown-Version');
        }

        $response = $next($request);
        $response->headers->set('Hometown-Version', $version);

        return $response;
    }
}
