<?php

declare(strict_types=1);

namespace App\Models\Oauth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A third party's app a pro approved, with the scopes the pro granted, until the pro or the app disconnects.
 *
 * @property int $id
 * @property string $oauth_client_id
 * @property int $user_id
 * @property int|null $company_id
 * @property int|null $plugin_install_id
 * @property list<string> $granted_scopes
 * @property Carbon $installed_at
 * @property Carbon|null $revoked_at
 */
class OauthAppInstall extends Model
{
    protected $fillable = ['oauth_client_id', 'user_id', 'company_id', 'plugin_install_id', 'granted_scopes', 'installed_at', 'revoked_at'];

    /** @return BelongsTo<OauthClient, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(OauthClient::class, 'oauth_client_id');
    }

    #[Override]
    protected function casts(): array
    {
        return ['granted_scopes' => 'array', 'installed_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
