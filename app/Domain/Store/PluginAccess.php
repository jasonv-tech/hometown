<?php

declare(strict_types=1);

namespace App\Domain\Store;

use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Enums\Store\PluginInstallStatus;
use App\Enums\Store\PluginPricingModel;
use App\Models\Store\Plugin;
use App\Models\Store\PluginInstall;
use App\Models\User;

/** Whether a pro uses a plugin: turned on, or every feature of it already theirs through their plan. */
final readonly class PluginAccess
{
    public function __construct(private EntitlementResolverContract $rights) {}

    public function uses(User $user, Plugin $plugin): bool
    {
        return $this->planGives($user, $plugin)
            || ($plugin->pricing_model !== PluginPricingModel::Included
                && PluginInstall::query()->where('plugin_id', $plugin->id)->where('user_id', $user->id)->where('status', PluginInstallStatus::Active)->exists());
    }

    /** Every feature of the plugin, its AI's included, is already the pro's, through their plan. */
    public function planGives(User $user, Plugin $plugin): bool
    {
        $keys = array_values(array_filter([...(array) $plugin->feature_keys, ...(array) $plugin->ai_feature_keys], is_string(...)));

        return $keys !== [] && array_filter($keys, fn (string $key): bool => ! $this->rights->has($user, $key)) === [];
    }
}
