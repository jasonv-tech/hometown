<?php

declare(strict_types=1);

namespace App\Models\Oauth;

use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Client;
use Override;

/**
 * A third party's app: authorization code with PKCE only, the scopes it needs and the ones a pro may decline,
 * and a consent screen every time it asks for more.
 *
 * @property string $id
 * @property string $name
 * @property-read list<string> $redirect_uris
 * @property list<string>|null $scopes
 * @property list<string>|null $optional_scopes
 * @property bool $pkce_required
 * @property int|null $developer_account_id
 * @property int|null $plugin_id
 * @property string|null $install_url
 */
class OauthClient extends Client
{
    /** No app is approved silently: the pro sees what it asks for. */
    #[Override]
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return false;
    }

    /** @return list<string> */
    public function requiredScopes(): array
    {
        return array_values(array_filter((array) $this->scopes, is_string(...)));
    }

    /** @return list<string> */
    public function optionalScopes(): array
    {
        return array_values(array_filter((array) $this->optional_scopes, is_string(...)));
    }

    #[Override]
    protected function casts(): array
    {
        return [...parent::casts(), 'scopes' => 'array', 'optional_scopes' => 'array', 'pkce_required' => 'boolean'];
    }
}
