<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Domain\Home\HomeTiles;
use App\Enums\Store\PluginActivationKind;
use App\Enums\Store\PluginInstallStatus;
use App\Enums\Store\PluginPricingModel;
use App\Exceptions\Store\PluginActivationRefused;
use App\Jobs\Store\NotifyCapabilitiesChangedJob;
use App\Models\Store\Plugin;
use App\Models\Store\PluginInstall;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turns a plugin on for a pro: a free one always, a monthly or one-time one only with its right. A bundle turns on each
 * plugin it holds. The install is one row per pro and plugin, so a repeat only refreshes it.
 */
final readonly class ActivatePluginAction
{
    public function __construct(private EntitlementResolverContract $rights, private ApplyBusinessInABoxAction $businessInABox) {}

    /**
     * @param  array<string, mixed>|null  $settings
     * @return list<PluginInstall>
     *
     * @throws PluginActivationRefused
     */
    public function execute(User $user, Plugin $plugin, ?array $settings = null, ?string $source = null): array
    {
        if ($plugin->pricing_model->isSold() && ! $this->rights->has($user, $plugin->feature())) {
            throw PluginActivationRefused::needsRight($plugin);
        }

        // A feature the plan already holds has nothing to turn on, and never comes on without the plan.
        if ($plugin->pricing_model === PluginPricingModel::Included) {
            throw PluginActivationRefused::partOfPlan();
        }

        $plugins = $plugin->activation_kind === PluginActivationKind::Bundle
            ? Plugin::query()->whereIn('slug', $this->heldSlugs($plugin))->get()->all()
            : [$plugin];
        $installs = DB::transaction(fn (): array => array_map(
            fn (Plugin $one): PluginInstall => $this->install($user, $one, $one->is($plugin) ? $settings : null, $plugin->activation_kind === PluginActivationKind::Bundle ? 'bundle' : $source),
            $plugins,
        ));
        dispatch(new NotifyCapabilitiesChangedJob($user->id))->afterCommit();

        return array_values($installs);
    }

    /** @return list<string> the slugs of the plugins a bundle grants */
    private function heldSlugs(Plugin $bundle): array
    {
        $slugs = [];
        foreach ($bundle->feature_keys as $feature) {
            if (str_starts_with($feature, 'plugin.')) {
                $slugs[] = substr($feature, 7);
            }
        }

        return $slugs;
    }

    /** @param array<string, mixed>|null $settings */
    private function install(User $user, Plugin $plugin, ?array $settings, ?string $source): PluginInstall
    {
        $install = PluginInstall::query()->firstOrNew(['plugin_id' => $plugin->id, 'user_id' => $user->id]);
        // A Business-in-a-Box sets the company up the first time it is turned on.
        $applied = $plugin->activation_kind === PluginActivationKind::Config && str_starts_with($plugin->slug, 'biab-') && ! $install->exists
            ? $this->businessInABox->execute($user, $plugin)
            : null;
        $install->forceFill([
            'company_id' => $user->company?->id,
            'status' => PluginInstallStatus::Active,
            'settings' => $settings ?? $applied ?? $install->settings ?? $plugin->default_config,
            'entitlement_source' => $source ?? $install->entitlement_source,
            'installed_at' => $install->exists && $install->status === PluginInstallStatus::Active ? $install->installed_at : now(),
            'removed_at' => null,
        ])->save();
        // Turned on, it goes on the pro's home (Jason, 7-nov).
        HomeTiles::added($user, $plugin);
        User::query()->whereKey($user->id)->increment('capabilities_version');

        return $install;
    }
}
