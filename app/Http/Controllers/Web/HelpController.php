<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\HelpSearchService;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Public help center surface. Renders the index, category pages,
 * individual articles, and search. Admin CMS lives in a separate
 * controller under /dashboard/v2/help (next iteration).
 */
final class HelpController extends Controller
{
    public function __construct(private readonly HelpSearchService $search) {}

    public function index(): Factory|View
    {
        // A topic with nothing published is not listed: "coming soon" promised what was not there.
        $categories = ArticleCategory::with(['articles' => static fn (QueryBuilder $q): QueryBuilder => $q->whereNotNull('published_at')->where('published_at', '<=', now())->orderBy('title')])
            ->whereHas('articles', fn (QueryBuilder $q): QueryBuilder => $q->published())
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('web.help.index', ['categories' => $categories]);
    }

    public function show(string $categorySlug, string $articleSlug): Factory|View
    {
        $category = ArticleCategory::where('slug', $categorySlug)->firstOrFail();
        $article = Article::published()
            ->where('article_category_id', $category->id)
            ->where('slug', $articleSlug)
            ->firstOrFail();

        $related = Article::published()
            ->where('article_category_id', $category->id)
            ->where('id', '!=', $article->id)
            ->limit(5)
            ->get();

        return view('web.help.article', ['article' => $article, 'category' => $category, 'related' => $related]);
    }

    public function search(Request $request): JsonResponse|RedirectResponse|\Illuminate\View\View
    {
        $q = trim($request->string('q', '')->toString());
        $results = $q !== '' ? $this->search->search($q, 25) : collect();

        // Searching for nothing lands on the help center, not on "Results for “”".
        if ($q === '' && ! $request->wantsJson()) {
            return to_route('help.index');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'query' => $q,
                'results' => $results->values()->all(),
            ]);
        }

        return view('web.help.search', [
            'query' => $q,
            'results' => $results,
        ]);
    }
}
