<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Enums\Store\PluginStatus;
use App\Exceptions\Store\PluginActivationRefused;
use App\Models\Store\Plugin;
use App\Models\User;

/** Turns on what a purchase bought: the plugin, or each plugin a bundle holds, marked with where the right came from. */
final readonly class InstallPurchasedPluginsAction
{
    public function __construct(private ActivatePluginAction $activate) {}

    /** @param list<string> $features plugin.<slug> and bundle.<name> features the purchase granted */
    public function execute(User $user, array $features, string $source): void
    {
        foreach (Plugin::query()->where('status', '!=', PluginStatus::Retired)->get() as $plugin) {
            if (! in_array($plugin->feature(), $features, true)) {
                continue;
            }

            try {
                $this->activate->execute($user, $plugin, source: $source);
            } catch (PluginActivationRefused) {
                // The right is written in the same transaction; a refusal here means it already ended.
            }
        }
    }
}
