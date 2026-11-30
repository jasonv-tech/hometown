<?php

declare(strict_types=1);

namespace App\Actions\Oauth;

use App\Enums\Store\PluginStatus;
use App\Models\Oauth\OauthAppInstall;
use App\Models\Oauth\OauthClient;
use App\Models\Store\Plugin;
use App\Models\Store\PluginInstall;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * A pro approved an app, or its token was refreshed: the install keeps the scopes the pro granted, the latest
 * grant wins, and an app with a store plugin keeps that plugin's install in step.
 */
final readonly class InstallAppAction
{
    public function execute(string $tokenId, string $clientId, ?string $userId): ?OauthAppInstall
    {
        $user = $userId === null ? null : User::query()->find((int) $userId);
        $client = OauthClient::query()->find($clientId);
        if (! $user instanceof User || ! $client instanceof OauthClient) {
            return null;
        }

        $scopes = json_decode(Typed::string(DB::table('oauth_access_tokens')->where('id', $tokenId)->value('scopes')), true);
        $granted = array_values(array_filter(is_array($scopes) ? $scopes : [], is_string(...)));

        return DB::transaction(static function () use ($user, $client, $granted): OauthAppInstall {
            $install = OauthAppInstall::query()->firstOrNew(['oauth_client_id' => $client->id, 'user_id' => $user->id]);
            $pluginInstall = $client->plugin_id === null ? null : PluginInstall::query()->where('plugin_id', $client->plugin_id)->where('user_id', $user->id)->first();
            $install->forceFill([
                'company_id' => $user->company?->id, 'granted_scopes' => $granted, 'revoked_at' => null,
                'installed_at' => $install->exists && $install->revoked_at === null ? $install->installed_at : now(),
                'plugin_install_id' => $pluginInstall?->id,
            ])->save();
            $pluginInstall?->forceFill(['granted_scopes' => $granted, 'pending_scopes' => null])->save();
            self::publishOnceInstalledThrice($client);

            return $install;
        });
    }

    /** An approved third-party plugin is listed once three pros really installed it. */
    private static function publishOnceInstalledThrice(OauthClient $client): void
    {
        $plugin = $client->plugin_id === null ? null : Plugin::query()->find($client->plugin_id);
        if ($plugin instanceof Plugin && $plugin->status === PluginStatus::Review
            && OauthAppInstall::query()->where('oauth_client_id', $client->id)->whereNull('revoked_at')->count() >= 3) {
            $plugin->forceFill(['status' => PluginStatus::Published, 'published_at' => now()])->save();
        }
    }
}
