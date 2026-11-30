<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Domain\Store\PluginAccess;
use App\Domain\Store\PluginRatings;
use App\Models\Store\Plugin;
use App\Models\Store\PluginRating;
use App\Models\User;

/** A pro rates a plugin they use, from one to five stars; rating again replaces their stars. */
final readonly class RatePluginAction
{
    public function __construct(private PluginAccess $access) {}

    /** @return array{mine: int, rating: array{average: float, count: int}|null}|null null when the pro does not use the plugin */
    public function execute(User $user, Plugin $plugin, int $stars): ?array
    {
        if (! $this->access->uses($user, $plugin)) {
            return null;
        }

        $stars = max(1, min(5, $stars));
        PluginRating::query()->updateOrCreate(['plugin_id' => $plugin->id, 'user_id' => $user->id], ['stars' => $stars]);

        return ['mine' => $stars, 'rating' => PluginRatings::shown(PluginRatings::all($plugin->id), $plugin->id)];
    }
}
