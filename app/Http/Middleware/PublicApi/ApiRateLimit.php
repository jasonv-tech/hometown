<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi;

use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiCaller;
use App\Support\Typed;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requests per minute per key and per day per tenant, with the IETF RateLimit
 * headers and their X- forms on every answer.
 */
final class ApiRateLimit
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = ApiCaller::tenant();
        $key = ApiCaller::key();
        $limit = max(1, Typed::int($tenant->rate_limit_per_minute));
        // An OAuth call has no key row; its bucket is the app's for that pro.
        $bucket = 'platform:rpm:'.($key->exists ? $key->id : $key->public_id);

        if (RateLimiter::tooManyAttempts($bucket, $limit)) {
            $wait = RateLimiter::availableIn($bucket);
            throw Problem::make('rate_limited', "More than {$limit} requests a minute. Try again in {$wait} seconds.", headers: [...$this->headers($limit, 0, $wait), 'Retry-After' => (string) $wait]);
        }

        $day = 'platform:rpd:'.$tenant->id.':'.now()->format('Y-m-d');
        Cache::add($day, 0, now()->addDay());
        if (Typed::int(Cache::get($day, 0)) >= Typed::int($tenant->daily_request_cap)) {
            $wait = (int) now()->diffInSeconds(now()->addDay()->startOfDay());
            throw Problem::make('daily_quota_reached', 'This account reached its requests for today. Retry-After gives the seconds until the count restarts.', headers: ['Retry-After' => (string) $wait]);
        }

        RateLimiter::hit($bucket, 60);
        Cache::increment($day);

        $response = $next($request);
        foreach ($this->headers($limit, RateLimiter::remaining($bucket, $limit), RateLimiter::availableIn($bucket)) as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }

    /** @return array<string, string> */
    private function headers(int $limit, int $remaining, int $reset): array
    {
        return [
            'RateLimit-Policy' => "{$limit};w=60",
            'RateLimit' => "limit={$limit}, remaining={$remaining}, reset={$reset}",
            'X-RateLimit-Limit' => (string) $limit,
            'X-RateLimit-Remaining' => (string) $remaining,
            'X-RateLimit-Reset' => (string) $reset,
        ];
    }
}
