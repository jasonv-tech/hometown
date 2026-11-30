<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi;

use App\Actions\Platform\AnomalyDetector;
use App\Models\Platform\ApiCaller;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiTenant;
use App\Services\Platform\RequestLogger;
use App\Support\Ai\AiContext;
use App\Support\Typed;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * One api_requests row for every answered call of a known tenant: what usage,
 * the 5xx alert and the p95 read. The client's address is kept only as a hash.
 */
final class MeterApiRequest
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $started = hrtime(true);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        try {
            $body = json_decode(Typed::string($response->getContent()), true);
            $tenant = ApiCaller::tenant();
            $row = ApiRequest::create([
                'public_id' => resolve(AiContext::class)->traceId(),
                'api_tenant_id' => $tenant->id,
                'api_key_id' => ApiCaller::key()->id,
                'environment' => ApiCaller::key()->environment->value,
                'method' => $request->method(),
                'route' => mb_substr($this->route($request), 0, 80),
                'api_version' => $tenant->api_version?->format('Y-m-d') ?? config('platform.current_version'),
                'status_code' => $response->getStatusCode(),
                'error_code' => is_array($body) && $response->getStatusCode() >= 400 ? Typed::filled(mb_substr(Typed::string($body['code'] ?? ''), 0, 40)) : null,
                // A replay carries the first answer's X-Credits-Used, but nothing was spent again.
                'credits_charged' => $response->headers->has('Idempotent-Replayed') ? 0 : $this->charged($request, $response),
                'latency_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
                'ip_hash' => hash('sha256', $request->ip().'|'.config('app.key')),
                'idempotency_key' => $request->isMethod('POST') ? Typed::filled(mb_substr(Typed::string($request->header('Idempotency-Key', '')), 0, 64)) : null,
                'occurred_at' => now(),
            ]);
            $request->attributes->set('platform.api_request', $row);
            $this->watch($request);
        } catch (Throwable $throwable) {
            // A metering row never costs the client its answer.
            Log::channel('stack')->warning('[Platform] could not meter a request', ['error' => $throwable->getMessage()]);
        }

        return $response;
    }

    /** After the answer is sent: the bodies, kept for the tenant's retention so its owner can read them. */
    public function terminate(Request $request, Response $response): void
    {
        $row = $request->attributes->get('platform.api_request');
        $tenant = ApiCaller::tenantOrNull();
        if (! $row instanceof ApiRequest || ! $tenant instanceof ApiTenant) {
            return;
        }

        try {
            resolve(RequestLogger::class)->record($row, $tenant, $request, $response);
        } catch (Throwable $throwable) {
            Log::channel('stack')->warning('[Platform] could not keep a request log', ['error' => $throwable->getMessage()]);
        }
    }

    /**
     * What the call spent. An async estimate's job writes its charge on this row when it finishes; one
     * that finished before this row was written (a queue that runs jobs at once) already holds it.
     */
    private function charged(Request $request, mixed $response): int
    {
        if (! $response instanceof Response) {
            return 0;
        }

        $async = $request->attributes->get('platform.async_estimate');
        if (! $response->headers->has('X-Credits-Used') && is_int($async)) {
            return Typed::int(ApiEstimate::query()->withoutGlobalScopes()->whereKey($async)->value('credits_charged'));
        }

        return Typed::int($response->headers->get('X-Credits-Used', '0'));
    }

    private function route(Request $request): string
    {
        $route = $request->route();

        return $route instanceof Route ? $route->uri() : $request->path();
    }

    /** The country rule of AnomalyDetector looks at every call. */
    private function watch(Request $request): void
    {
        $header = config('platform.anomaly.new_country.header');
        $key = ApiCaller::keyOrNull();
        if ($key instanceof ApiKey && $key->exists) {
            resolve(AnomalyDetector::class)->onRequest($key, is_string($header) ? $request->header($header) : null);
        }
    }
}
