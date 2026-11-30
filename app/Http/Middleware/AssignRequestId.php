<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Ai\AiContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Gives every request an id and returns it in `X-Request-Id`. More in docs/internal/audit/AssignRequestId.md. */
final class AssignRequestId
{
    public const string HEADER = 'X-Request-Id';

    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $traceId = 'req_'.Str::ulid();
        resolve(AiContext::class)->setTraceId($traceId)->markInRequest();

        $response = $next($request);
        $response->headers->set(self::HEADER, $traceId);

        return $response;
    }
}
