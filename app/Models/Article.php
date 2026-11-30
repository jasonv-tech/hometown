<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToAuthor;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * Help-center article. Markdown is the source of truth (`body_md`); `body_html` is cached on save by the admin CMS for
 * fast public reads. Searches go through HelpSearchService (MySQL fulltext + LIKE fallback). The AiHelpAnswerService
 * feeds top-N candidates to GPT to compose cited natural-language answers for /help/api/ask.
 */
class Article extends Model
{
    use BelongsToAuthor;

    protected $fillable = [
        'article_category_id',
        'slug',
        'title',
        'excerpt',
        'body_md',
        'body_html',
        'tags',
        'language',
        'published_at',
        'author_id',
    ];

    /** @return BelongsTo<ArticleCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
