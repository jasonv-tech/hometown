<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi;

use App\Enums\Platform\ApiTenantKind;
use App\Enums\Platform\ApiTenantStatus;
use App\Exceptions\PublicApi\Problem;
use App\Http\Middleware\PublicApi\Concerns\ReadsTheApiKey;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Support\Ai\AiContext;
use App\Support\Typed;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Estimate API's only credential is a key in the Authorization header: no
 * session, no cookie. The key's tenant is bound for the rest of the request, and
 * every tenant-owned query is limited to it (BelongsToApiTenant).
 */
final readonly class AuthenticateApiKey
{
    use ReadsTheApiKey;

    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->keyOf($request);
        $tenant = $this->tenantOf($key);
        $cidrs = array_values(array_filter((array) $key->allowed_cidrs, is_string(...)));
        if ($cidrs !== [] && ! IpUtils::checkIp(Typed::string($request->ip()), $cidrs)) {
            throw Problem::make('ip_not_allowed', 'This key cannot be used from '.$request->ip().'.');
        }

        app()->instance('platform.tenant', $tenant);
        app()->instance('platform.key', $key);

        resolve(AiContext::class)->setApiTenantId($tenant->id);

        // Once a minute is enough to say when a key was last used.
        self::noteTheUse($key, $request);

        return $next($request);
    }

    /** The key's account, refused when it is not serving calls or a live key lacks the current terms. */
    private function tenantOf(ApiKey $key): ApiTenant
    {
        $tenant = $key->tenant;
        if (! $tenant instanceof ApiTenant || ! $tenant->isActive()) {
            throw Problem::make('tenant_suspended', $tenant?->status === ApiTenantStatus::Pending ? 'This account is not active yet.' : 'This account is suspended.');
        }

        // A pro's business key reaches its own routes, and /v1/customers, which answers by the key's kind.
        if ($tenant->kind === ApiTenantKind::Business && ! request()->is('v1/customers', 'v1/customers/*')) {
            throw Problem::make('business_key_not_allowed', 'This key is for the Business API. Use a key of your Estimate API account here.');
        }

        if ($key->isLive() && $tenant->liveBlockedByTerms()) {
            throw Problem::make('terms_not_accepted', 'Live keys stopped working because the current API Terms were not accepted. The account owner can accept them in the dashboard.');
        }

        return $tenant;
    }
}
