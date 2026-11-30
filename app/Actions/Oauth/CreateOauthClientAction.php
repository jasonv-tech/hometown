<?php

declare(strict_types=1);

namespace App\Actions\Oauth;

use App\Enums\Platform\BusinessScope;
use App\Models\Oauth\OauthClient;
use App\Models\Platform\ApiTenant;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * A developer's app: authorization code and refresh only, exact https redirect URIs (any port on localhost), the
 * scopes it needs and the ones a pro may decline. The secret is hashed; its plain value is returned once.
 */
final readonly class CreateOauthClientAction
{
    /**
     * @param  list<string>  $redirectUris
     * @param  list<string>  $scopes
     * @param  list<string>  $optionalScopes
     * @return array{0: OauthClient, 1: string}
     */
    public function execute(ApiTenant $developer, string $name, array $redirectUris, array $scopes, array $optionalScopes): array
    {
        foreach ($redirectUris as $uri) {
            $host = (string) parse_url($uri, PHP_URL_HOST);
            if (parse_url($uri, PHP_URL_SCHEME) !== 'https' && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
                throw new InvalidArgumentException("{$uri} is not an https address.");
            }
        }

        $known = BusinessScope::values();
        $secret = 'hwcs_'.Str::random(48);
        $client = new OauthClient;
        $client->forceFill([
            'name' => $name, 'secret' => $secret, 'provider' => 'users', 'revoked' => false,
            'redirect_uris' => array_values($redirectUris), 'grant_types' => ['authorization_code', 'refresh_token'],
            'owner_type' => $developer->getMorphClass(), 'owner_id' => $developer->id,
            'scopes' => array_values(array_intersect($scopes, $known)), 'optional_scopes' => array_values(array_intersect($optionalScopes, $known)),
            'pkce_required' => true,
        ])->save();

        return [$client, $secret];
    }
}
