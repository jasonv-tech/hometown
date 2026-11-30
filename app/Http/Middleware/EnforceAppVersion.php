<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Store\AppVersionPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses an app older than its platform still serves, with 426 and the store link. A request without the
 * version headers passes unless the policy says otherwise, because the web and old builds send none.
 */
final class EnforceAppVersion
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $platform = strtolower((string) $request->header('X-App-Platform', ''));
        $version = (string) $request->header('X-App-Version', '');
        $policy = in_array($platform, ['ios', 'android'], true) ? $this->policy($platform) : null;
        if (! $policy instanceof AppVersionPolicy) {
            return $next($request);
        }

        $refused = $version === '' ? $policy->enforce_missing_header : $policy->refuses($version);

        return $refused
            ? response()->json(['message' => 'Update required', 'error' => 'app_upgrade_required', 'store_url' => $policy->store_url], 426)
            : $next($request);
    }

    private function policy(string $platform): ?AppVersionPolicy
    {
        $policy = Cache::remember('app-version-policy:'.$platform, now()->addMinutes(5), static fn (): ?AppVersionPolicy => AppVersionPolicy::query()->where('platform', $platform)->first());

        return $policy instanceof AppVersionPolicy ? $policy : null;
    }
}
