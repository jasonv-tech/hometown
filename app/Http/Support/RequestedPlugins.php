<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\Store\PluginRequest;
use App\Models\Store\PluginRequestBuilder;
use App\Models\Store\PluginRequestVote;
use App\Support\Typed;
use Illuminate\Support\Facades\Schema;

/**
 * The apps and plugins pros and their customers asked for. The curated list is Jason's directory (10-nov), kept in
 * resources/js/data/requestedPlugins.json; the requests people send from /requests join it once the team approves
 * them. Votes and the developers who said they will build one live in the database, keyed by slug.
 */
final class RequestedPlugins
{
    /** @var list<array<string, mixed>>|null */
    private static ?array $curated = null;

    /** @return list<array<string, mixed>> */
    public static function curated(): array
    {
        if (self::$curated === null) {
            $rows = json_decode((string) file_get_contents(resource_path('js/data/requestedPlugins.json')), true);
            self::$curated = array_values(array_map(Typed::keyed(...), Typed::list($rows)));
        }

        return self::$curated;
    }

    /**
     * The approved requests people sent, newest first, in the page's shape.
     *
     * @return list<array<string, mixed>>
     */
    public static function submitted(): array
    {
        if (! Schema::hasTable('plugin_requests')) {
            return [];
        }

        return array_values(PluginRequest::query()->where('status', PluginRequest::APPROVED)->latest('id')->get()->map(static fn (PluginRequest $row): array => $row->toDirectoryRow())->all());
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return [...self::curated(), ...self::submitted()];
    }

    /** @return array<string, mixed>|null */
    public static function find(string $slug): ?array
    {
        foreach (self::all() as $row) {
            if ($row['slug'] === $slug) {
                return $row;
            }
        }

        return null;
    }

    public static function exists(string $slug): bool
    {
        return self::find($slug) !== null;
    }

    public static function count(): int
    {
        return count(self::all());
    }

    /** Still waiting for someone to build them. */
    public static function open(): int
    {
        return count(array_filter(self::all(), static fn (array $row): bool => $row['state'] === 'open'));
    }

    /** @return array<string, int> */
    public static function votes(): array
    {
        return self::countBySlug(PluginRequestVote::class, 'plugin_request_votes');
    }

    /** @return array<string, int> */
    public static function builders(): array
    {
        return self::countBySlug(PluginRequestBuilder::class, 'plugin_request_builders');
    }

    /**
     * Other requests in the same first category and side, for the bottom of a request's page.
     *
     * @param  array<string, mixed>  $row
     * @return list<array<string, mixed>>
     */
    public static function related(array $row, int $limit): array
    {
        $cat = Typed::string(Typed::list($row['cats'] ?? [])[0] ?? '');
        $same = array_filter(self::all(), static fn (array $other): bool => $other['slug'] !== $row['slug'] && $other['side'] === $row['side'] && in_array($cat, Typed::list($other['cats'] ?? []), true));

        return array_slice(array_values($same), 0, $limit);
    }

    /**
     * The first plugins for pros nobody has built, as the store and the developers' page show them.
     *
     * @return list<array{name: string, text: string}>
     */
    public static function teaser(int $limit): array
    {
        $open = array_filter(self::curated(), static fn (array $row): bool => $row['state'] === 'open' && $row['side'] === 'pros' && $row['kind'] === 'plugin' && ! in_array('Integrations wanted', Typed::list($row['cats']), true));

        return array_map(static fn (array $row): array => ['name' => Typed::string($row['name']), 'text' => Typed::string($row['text'])], array_slice(array_values($open), 0, $limit));
    }

    /**
     * @param  class-string<PluginRequestVote|PluginRequestBuilder>  $model
     * @return array<string, int>
     */
    private static function countBySlug(string $model, string $table): array
    {
        if (! Schema::hasTable($table)) {
            return [];
        }

        $counts = [];
        foreach ($model::query()->selectRaw('slug, count(*) as total')->groupBy('slug')->get() as $row) {
            $counts[Typed::string($row->getAttribute('slug'))] = Typed::int($row->getAttribute('total'));
        }

        return $counts;
    }
}
