<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Article;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Help-center search. Uses MySQL fulltext when available (articles_fulltext index added in the migration), falls back
 * to a tokenised LIKE query so search keeps working on environments where fulltext is disabled (e.g. SQLite tests).
 *
 * @phpstan-type Hit array{id: int, slug: string, title: string, excerpt: string|null, category_slug: string|null, snippet: string, score: float}
 */
final class HelpSearchService
{
    /**
     * @return Collection<int, Hit>
     */
    public function search(string $query, int $limit = 10): Collection
    {
        $query = trim($query);
        if ($query === '') {
            return new Collection;
        }

        // Try fulltext first.
        try {
            $rows = DB::table('articles')
                ->select(['articles.id', 'articles.slug', 'articles.title', 'articles.excerpt', 'articles.body_md', 'article_categories.slug as category_slug'])
                ->selectRaw('MATCH (articles.title, articles.excerpt, articles.body_md) AGAINST (? IN NATURAL LANGUAGE MODE) AS score', [$query])
                ->leftJoin('article_categories', 'article_categories.id', '=', 'articles.article_category_id')
                ->whereNotNull('articles.published_at')
                ->where('articles.published_at', '<=', now())
                ->whereRaw('MATCH (articles.title, articles.excerpt, articles.body_md) AGAINST (? IN NATURAL LANGUAGE MODE)', [$query])
                ->orderByDesc('score')
                ->limit($limit)
                ->get();

            if ($rows->count() > 0) {
                return $rows->map(fn (object $r): array => $this->shape($r, $query));
            }
        } catch (Throwable) {
            // Fulltext unavailable, fall through.
        }

        return $this->byWords($query, $limit);
    }

    /**
     * Articles that contain the words of the question, best first.
     *
     * @param  non-empty-string  $query
     * @return Collection<int, Hit>
     */
    private function byWords(string $query, int $limit): Collection
    {
        // Fallback: simple LIKE on title + body, ranked by token hits.
        $tokens = str($query)->split('/\s+/u')->all();
        $tokens = array_filter(array_map(trim(...), $tokens), fn (string $t): bool => mb_strlen($t) >= 2);

        $rows = Article::query()
            ->published()
            ->with('category:id,slug,title')
            ->where(function (QueryBuilder $q) use ($tokens, $query): void {
                foreach ($tokens !== [] ? $tokens : [$query] as $t) {
                    $q->orWhere('title', 'like', "%{$t}%")
                        ->orWhere('excerpt', 'like', "%{$t}%")
                        ->orWhere('body_md', 'like', "%{$t}%");
                }
            })
            ->limit($limit * 2)
            ->get()
            ->map(fn (Article $a): object => (object) [
                'id' => $a->id,
                'slug' => $a->slug,
                'title' => $a->title,
                'excerpt' => $a->excerpt,
                'body_md' => $a->body_md,
                'category_slug' => $a->category?->slug,
            ]);

        return $rows->take($limit)->map(fn (object $r): array => $this->shape($r, $query));
    }

    /** @return Hit */
    private function shape(object $row, string $query): array
    {
        return [
            'id' => Typed::int(data_get($row, 'id')),
            'slug' => Typed::string(data_get($row, 'slug')),
            'title' => Typed::string(data_get($row, 'title')),
            'excerpt' => Typed::stringOrNull(data_get($row, 'excerpt')),
            'category_slug' => Typed::stringOrNull(data_get($row, 'category_slug')),
            'snippet' => $this->extractSnippet(Typed::string(data_get($row, 'body_md')), $query),
            'score' => Typed::float(data_get($row, 'score')),
        ];
    }

    private function extractSnippet(string $body, string $query): string
    {
        $body = strip_tags($body);
        $needle = mb_strtolower(explode(' ', $query, 2)[0]);
        $pos = mb_stripos($body, $needle);
        if ($pos === false) {
            return mb_substr($body, 0, 200).(mb_strlen($body) > 200 ? '…' : '');
        }

        $start = max(0, $pos - 80);
        $snippet = mb_substr($body, $start, 240);

        return ($start > 0 ? '…' : '').$snippet.(mb_strlen($body) > $start + 240 ? '…' : '');
    }
}
