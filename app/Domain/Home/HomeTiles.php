<?php

declare(strict_types=1);

namespace App\Domain\Home;

use App\Models\HomeLayout;
use App\Models\Store\Plugin;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Carbon;

/**
 * The tools on a pro's app home, in their order. Jason, 7-nov: the home shows what each pro added from the store, and
 * a pro arranges it. A pro who never changed it sees the default: every tool for those who were here before the store
 * took over the home, the basics for a new pro, and only the way to the store in the open edition.
 */
final class HomeTiles
{
    /** Every tile the app knows, in its own order. */
    public const array ALL = ['send_text', 'new_job', 'customers', 'snap', 'quote', 'invoices', 'receipts', 'mileage', 'schedule', 'prospects', 'how_to', 'materials', 'add_ons'];

    /** Always there: a new job, and the way to the store. */
    public const array FIXED = ['new_job', 'add_ons'];

    public const array BASICS = ['send_text', 'new_job', 'customers', 'quote', 'invoices', 'schedule', 'add_ons'];

    /** The plugin that puts each tile on the home when a pro adds it. */
    public const array PLUGIN_OF = [
        'customers' => 'customers', 'quote' => 'quotes', 'invoices' => 'invoices', 'schedule' => 'schedule',
        'snap' => 'photo-estimate-ai', 'receipts' => 'receipt-scanner', 'mileage' => 'mileage-log',
        'prospects' => 'prospects', 'how_to' => 'how-to-guides', 'materials' => 'materials-and-prices',
    ];

    /**
     * The tiles this install can open: no photo estimate without an estimator, no prospects without Maps.
     *
     * @return list<string>
     */
    public static function available(bool $estimator, bool $maps): array
    {
        return array_values(array_filter(self::ALL, static fn (string $tile): bool => ($tile !== 'snap' || $estimator) && ($tile !== 'prospects' || $maps)));
    }

    /**
     * The pro's tiles in their order, with the fixed ones always there, and only those this server can open.
     *
     * @param  list<string>  $available  the tiles the edition offers
     * @return list<string>
     */
    public static function of(User $user, array $available): array
    {
        $tiles = self::saved($user) ?? self::defaultFor($user);

        return array_values(array_filter(self::withFixed($tiles), static fn (string $tile): bool => in_array($tile, $available, true)));
    }

    /**
     * Keeps the pro's order: only known tiles, each once, and the fixed ones put back if they were left out. A tile
     * the pro had that this install cannot open was never on their screen to keep or take off, so it stays.
     *
     * @param  list<string>  $tiles
     * @param  list<string>  $available
     * @return list<string>
     */
    public static function save(User $user, array $tiles, array $available = self::ALL): array
    {
        $kept = array_values(array_unique(array_filter($tiles, static fn (string $tile): bool => in_array($tile, self::ALL, true))));
        $unseen = array_values(array_diff(self::saved($user) ?? self::defaultFor($user), $available, $kept));
        $at = array_search('add_ons', $kept, true);
        array_splice($kept, is_int($at) ? $at : count($kept), 0, $unseen);
        $kept = self::withFixed($kept);
        HomeLayout::query()->updateOrCreate(['user_id' => $user->id], ['tiles' => $kept]);
        User::query()->whereKey($user->id)->increment('capabilities_version');

        return $kept;
    }

    /** A plugin turned on puts its tile on the home, before the store's, if it was not there. */
    public static function added(User $user, Plugin $plugin): void
    {
        $tile = array_search($plugin->slug, self::PLUGIN_OF, true);
        if (! is_string($tile)) {
            return;
        }

        $tiles = self::saved($user) ?? self::defaultFor($user);
        if (in_array($tile, $tiles, true)) {
            return;
        }

        $at = array_search('add_ons', $tiles, true);
        array_splice($tiles, is_int($at) ? $at : count($tiles), 0, [$tile]);
        HomeLayout::query()->updateOrCreate(['user_id' => $user->id], ['tiles' => self::withFixed($tiles)]);
    }

    /** A plugin turned off takes its tile off the home. */
    public static function removed(User $user, Plugin $plugin): void
    {
        $tile = array_search($plugin->slug, self::PLUGIN_OF, true);
        $tiles = self::saved($user) ?? self::defaultFor($user);
        if (! is_string($tile) || ! in_array($tile, $tiles, true)) {
            return;
        }

        HomeLayout::query()->updateOrCreate(['user_id' => $user->id], ['tiles' => array_values(array_diff($tiles, [$tile]))]);
    }

    /** @return list<string> */
    public static function defaultFor(User $user): array
    {
        if (config()->string('intelligence.edition') === 'community') {
            return self::FIXED;
        }

        $since = Carbon::parse(Typed::string(config('store.home_basics_since')));

        return $user->created_at !== null && $user->created_at->lt($since) ? self::ALL : self::BASICS;
    }

    /** @return list<string>|null */
    private static function saved(User $user): ?array
    {
        $tiles = HomeLayout::query()->whereKey($user->id)->value('tiles');
        $tiles = is_string($tiles) ? json_decode($tiles, true) : $tiles;

        return is_array($tiles) ? array_values(array_map(Typed::string(...), $tiles)) : null;
    }

    /**
     * @param  list<string>  $tiles
     * @return list<string>
     */
    private static function withFixed(array $tiles): array
    {
        if (! in_array('new_job', $tiles, true)) {
            array_unshift($tiles, 'new_job');
        }

        if (! in_array('add_ons', $tiles, true)) {
            $tiles[] = 'add_ons';
        }

        return array_values($tiles);
    }
}
