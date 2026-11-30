<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Domain\Home\HomeTiles;
use App\Actions\Oauth\UninstallAppAction;
use App\Enums\Store\PluginInstallStatus;
use App\Jobs\Store\NotifyCapabilitiesChangedJob;
use App\Models\Oauth\OauthAppInstall;
use App\Models\Store\Plugin;
use App\Models\Store\PluginInstall;
use App\Models\User;

/**
 * Turns a plugin off for a pro and keeps its settings, so turning it on again starts where it was. An app that came
 * with the plugin loses its access to the pro's account at the same time.
 */
final readonly class DeactivatePluginAction
{
    public function __construct(private UninstallAppAction $uninstall) {}

    /** False when the plugin was not on. */
    public function execute(User $user, Plugin $plugin): bool
    {
        $active = PluginInstall::query()->where('plugin_id', $plugin->id)->where('user_id', $user->id)->where('status', PluginInstallStatus::Active);
        $ids = (clone $active)->pluck('id')->all();
        $off = $active->update(['status' => PluginInstallStatus::Removed, 'removed_at' => now(), 'updated_at' => now()]) > 0;
        if ($off) {
            HomeTiles::removed($user, $plugin);
            User::query()->whereKey($user->id)->increment('capabilities_version');
            dispatch(new NotifyCapabilitiesChangedJob($user->id));
            OauthAppInstall::query()->whereIn('plugin_install_id', $ids)->whereNull('revoked_at')->get()->each(fn (OauthAppInstall $app) => $this->uninstall->execute($app));
        }

        return $off;
    }
}
