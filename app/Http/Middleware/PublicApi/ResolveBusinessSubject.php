<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi;

use App\Actions\Platform\OpenBusinessAccountAction;
use App\Data\Platform\BusinessSubject;
use App\Enums\Platform\ApiTenantKind;
use App\Exceptions\PublicApi\Problem;
use App\Http\Middleware\PublicApi\Concerns\ReadsTheApiKey;
use App\Models\Moderation\UserSuspension;
use App\Models\Oauth\OauthAppInstall;
use App\Models\Oauth\OauthClient;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Models\User;
use App\Support\Typed;
use Closure;
use Illuminate\Http\Request;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResourceServer;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Business API's only guard: the credential names the pro and the company it acts for. A key of an Estimate
 * API account is refused; the subject, the key and the account are bound for the rest of the request.
 */
final readonly class ResolveBusinessSubject
{
    use ReadsTheApiKey;

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // A key starts with hw_; anything else is an OAuth access token.
        $bearer = trim((string) preg_replace('/^Bearer\s+/i', '', (string) $request->header('Authorization', '')));
        if ($bearer !== '' && ! str_starts_with($bearer, 'hw_')) {
            $subject = $this->tokenSubject($request);
            self::refuseWritesOfASuspendedPro($request, $subject);
            app()->instance('platform.subject', $subject);

            return $next($request);
        }

        $key = $this->keyOf($request);
        $tenant = $key->tenant;
        if (! $tenant instanceof ApiTenant || $tenant->kind !== ApiTenantKind::Business || $tenant->company_id === null) {
            throw Problem::make('business_key_required', 'The Business API takes a key made in your contractor portal under Developer.');
        }

        if (! $tenant->isActive()) {
            throw Problem::make('tenant_suspended', 'This account is suspended.');
        }

        $cidrs = array_values(array_filter((array) $key->allowed_cidrs, is_string(...)));
        if ($cidrs !== [] && ! IpUtils::checkIp(Typed::string($request->ip()), $cidrs)) {
            throw Problem::make('ip_not_allowed', 'This key cannot be used from '.$request->ip().'.');
        }

        $subject = self::subjectOf($key, $tenant);
        self::refuseWritesOfASuspendedPro($request, $subject);
        app()->instance('platform.tenant', $tenant);
        app()->instance('platform.key', $key);
        app()->instance('platform.subject', $subject);
        self::noteTheUse($key, $request);

        return $next($request);
    }

    public static function subjectOf(ApiKey $key, ApiTenant $tenant): BusinessSubject
    {
        return new BusinessSubject(
            userId: $tenant->owner_user_id,
            companyId: (int) $tenant->company_id,
            scopes: array_values(array_filter((array) $key->scopes, is_string(...))),
            credential: 'api_key',
            apiKeyId: $key->id,
        );
    }

    /** The subject of an OAuth access token: its pro, the pro's company and the scopes the pro granted the app. */
    private function tokenSubject(Request $request): BusinessSubject
    {
        try {
            $psr = resolve(ResourceServer::class)->validateAuthenticatedRequest((new PsrHttpFactory)->createRequest($request));
        } catch (OAuthServerException $oAuthServerException) {
            $code = str_contains($oAuthServerException->getHint() ?? '', 'expired') ? 'oauth_token_expired' : (str_contains($oAuthServerException->getHint() ?? '', 'revoked') ? 'oauth_token_revoked' : 'oauth_token_invalid');

            throw Problem::make($code, 'The access token is not valid. Refresh it, or ask the pro to connect the app again.');
        }

        $clientId = Typed::string($psr->getAttribute('oauth_client_id'));
        $userId = Typed::int($psr->getAttribute('oauth_user_id'));
        if (! OauthClient::query()->whereKey($clientId)->where('revoked', false)->exists()) {
            throw Problem::make('oauth_token_revoked', 'This app was turned off.');
        }

        $install = OauthAppInstall::query()->where('oauth_client_id', $clientId)->where('user_id', $userId)->whereNull('revoked_at')->first();
        $user = User::query()->find($userId);
        if (! $install instanceof OauthAppInstall || ! $user instanceof User || $user->company === null) {
            throw Problem::make('oauth_token_revoked', 'The pro disconnected this app.');
        }

        $tenant = ApiTenant::query()->where('company_id', $user->company->id)->first() ?? resolve(OpenBusinessAccountAction::class)->execute($user, $user->company);
        if (! $tenant->isActive()) {
            throw Problem::make('tenant_suspended', 'This account is suspended.');
        }

        app()->instance('platform.tenant', $tenant);
        // Metering and limits read a key; an OAuth call is metered as the app acting for this pro, with no key row.
        app()->instance('platform.key', (new ApiKey)->forceFill(['public_id' => 'oauth_'.$clientId.'_'.$userId, 'api_tenant_id' => $tenant->id, 'environment' => 'live', 'scopes' => []]));

        $scopes = array_values(array_filter((array) $psr->getAttribute('oauth_scopes', []), is_string(...)));

        return new BusinessSubject(userId: $user->id, companyId: $user->company->id, scopes: array_values(array_intersect($scopes, $install->granted_scopes)), credential: 'oauth', oauthClientId: $clientId, installId: $install->id);
    }

    /** A pro the team suspended can still read through the API, as in the app, but not post, react or edit. */
    private static function refuseWritesOfASuspendedPro(Request $request, BusinessSubject $subject): void
    {
        if (! $request->isMethodSafe() && UserSuspension::query()->where('user_id', $subject->userId)->active()->exists()) {
            throw Problem::make('tenant_suspended', 'This pro\'s account is suspended.');
        }
    }
}
