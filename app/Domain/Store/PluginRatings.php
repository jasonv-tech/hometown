<?php

declare(strict_types=1);

namespace App\Domain\Store;

use App\Models\Store\PluginRating;

/** The stars each plugin holds, shown once enough pros rated it so one rating cannot set the score. */
final class PluginRatings
{
    public const int SHOWN_FROM = 3;

    /** @return array<int, array{average: float, count: int}> keyed by plugin id; every plugin, or only the one asked for */
    public static function all(?int $pluginId = null): array
    {
        $rows = PluginRating::query()->when($pluginId !== null, static fn ($query) => $query->where('plugin_id', $pluginId))
            ->selectRaw('plugin_id, AVG(stars) AS average, COUNT(*) AS total')->groupBy('plugin_id')->get();
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->getAttribute('plugin_id')] = ['average' => round((float) $row->getAttribute('average'), 1), 'count' => (int) $row->getAttribute('total')];
        }

        return $out;
    }

    /**
     * The score a card shows, or null while fewer than SHOWN_FROM pros rated it.
     *
     * @param  array<int, array{average: float, count: int}>  $all
     * @return array{average: float, count: int}|null
     */
    public static function shown(array $all, int $pluginId): ?array
    {
        $rating = $all[$pluginId] ?? null;

        return $rating !== null && $rating['count'] >= self::SHOWN_FROM ? $rating : null;
    }
}
