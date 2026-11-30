<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\Help\HelpMarkdown;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin CMS for the public Help center. Authors articles in Markdown,
 * caches body_html on save, and exposes the same fulltext search the
 * public site + AI ask endpoint use.
 */
final class HelpArticleController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Article::with('category:id,slug,title')->latest('updated_at');

        if (($q = trim($request->string('q')->toString())) !== '') {
            $query->where(function (Builder $sub) use ($q): void {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%")
                    ->orWhere('excerpt', 'like', "%{$q}%");
            });
        }

        $cat = Typed::filled($request->query('category'));
        if ($cat !== null) {
            $query->whereHas('category', fn (Builder $c): Builder => $c->where('slug', $cat));
        }

        return Inertia::render('help/index', [
            'articles' => $query->paginate(20)->withQueryString(),
            'categories' => ArticleCategory::orderBy('sort_order')->get(['id', 'slug', 'title']),
            'filters' => [
                'q' => $request->string('q', '')->toString(),
                'category' => $request->string('category', '')->toString(),
            ],
            'stats' => [
                'total' => Article::count(),
                'published' => Article::published()->count(),
                'drafts' => Article::whereNull('published_at')->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('help/editor', [
            'mode' => 'create',
            'article' => [
                'id' => null,
                'article_category_id' => null,
                'slug' => '',
                'title' => '',
                'excerpt' => '',
                'body_md' => '',
                'tags' => [],
                'language' => 'en',
                'published_at' => null,
            ],
            'categories' => ArticleCategory::orderBy('sort_order')->get(['id', 'slug', 'title']),
        ]);
    }

    public function edit(Article $article): Response
    {
        return Inertia::render('help/editor', [
            'mode' => 'edit',
            'article' => [
                'id' => $article->id,
                'article_category_id' => $article->article_category_id,
                'slug' => $article->slug,
                'title' => $article->title,
                'excerpt' => $article->excerpt,
                'body_md' => $article->body_md,
                'tags' => $article->tags ?? [],
                'language' => $article->language,
                'published_at' => $article->published_at?->toIso8601String(),
            ],
            'categories' => ArticleCategory::orderBy('sort_order')->get(['id', 'slug', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug(Typed::filled($data['slug'] ?? null) ?? Typed::string($data['title'] ?? null));
        $data['body_html'] = HelpMarkdown::toHtml(Typed::string($data['body_md'] ?? null));
        $data['author_id'] = $request->user()?->id;

        $article = new Article;
        $article->fill($data)->save();

        return to_route('admin.v2.help.edit', $article)
            ->with('flash_ok', 'Article created.');
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $article->slug === ($data['slug'] ?? null)
            ? $article->slug
            : $this->uniqueSlug(Typed::filled($data['slug'] ?? null) ?? Typed::string($data['title'] ?? null), $article->id);
        $data['body_html'] = HelpMarkdown::toHtml(Typed::string($data['body_md'] ?? null));

        $article->fill($data)->save();

        return to_route('admin.v2.help.edit', $article)
            ->with('flash_ok', 'Article saved.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return to_route('admin.v2.help.index')->with('flash_ok', 'Article deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return ValidInput::of($request->all(), [
            'article_category_id' => ['required', 'integer', 'exists:article_categories,id'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9-]*$/'],
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body_md' => ['required', 'string', 'max:50000'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:40'],
            'language' => ['nullable', 'string', 'max:5'],
            'published_at' => ['nullable', 'date'],
        ]);
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = (Typed::filled(Str::slug($base)) ?? 'article');
        $candidate = $slug;
        $i = 1;
        while (Article::where('slug', $candidate)
            ->when($ignoreId, fn (Builder $q): Builder => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $candidate = $slug.'-'.(++$i);
        }

        return $candidate;
    }
}
