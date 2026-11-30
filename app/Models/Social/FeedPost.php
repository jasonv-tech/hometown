<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Contracts\Moderation\Moderated;
use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToAuthor;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\Moderatable;
use App\Models\Concerns\Reactable;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class FeedPost extends AbstractModel implements Moderated
{
    use BelongsToAuthor;
    use HasPublicId;
    use Moderatable;
    use Reactable;
    use SoftDeletes;

    public const string PUBLIC_ID_PREFIX = 'post_';

    protected $table = 'feed_posts';

    /**
     * The before/after photo URLs the mobile feed reads. Only resolved when the `media` relation is loaded (the feed
     * queries load it), so serializing never lazy-loads one post at a time.
     */
    protected $appends = ['before_photos', 'after_photos'];

    /**
     * What a post card loads: its author, the media that may be shown, and its hashtags.
     *
     * @return array<int|string, string|Closure(QueryBuilder): void>
     */
    public static function asACard(bool $withHashtags = true): array
    {
        return [
            'author:id,first_name,last_name,profile_picture',
            'media' => static function (QueryBuilder $media): void {
                PostMedia::keepShowable($media);
            },
            ...($withHashtags ? ['hashtags'] : []),
        ];
    }

    /** @return HasMany<PostMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(PostMedia::class, 'post_id');
    }

    /** @return HasMany<PostComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class, 'post_id');
    }

    /** @return HasMany<PostShare, $this> */
    public function shares(): HasMany
    {
        return $this->hasMany(PostShare::class, 'post_id');
    }

    /** @return BelongsToMany<Hashtag, $this> */
    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'hashtag_post', 'post_id', 'hashtag_id');
    }

    /** @return BelongsTo<self, $this> */
    public function parentPost(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_post_id');
    }

    /** @return BelongsTo<self, $this> */
    public function originalPost(): BelongsTo
    {
        return $this->belongsTo(self::class, 'original_post_id');
    }

    /**
     * The images for the moderation judge, read by ModerationService::extractImagePaths. Only images: an mp4 sent as a
     * data URL is refused by the vision API ("Only image types are supported").
     *
     * @return list<array{path: string, disk: string}>
     */
    #[Override]
    public function mediaForModeration(): array
    {
        return array_values($this->media()->where('kind', 'image')->get()->map(static fn (PostMedia $m): array => ['path' => $m->path, 'disk' => $m->disk])->all());
    }

    /** @return Attribute<list<string>, never> */
    protected function beforePhotos(): Attribute
    {
        return Attribute::make(get: fn (): array => $this->photoUrlsByType('before'));
    }

    /** @return Attribute<list<string>, never> */
    protected function afterPhotos(): Attribute
    {
        return Attribute::make(get: fn (): array => $this->photoUrlsByType('after'));
    }

    /** @param  Builder<static>  $q */
    #[Scope]
    protected function published(Builder $q): void
    {
        $q->where('moderation_status', self::MODERATION_APPROVED)
            ->whereNotNull('published_at');
    }

    /**
     * Hides posts whose media is *only* a still-encoding video from the public feed, a post with at least one ready
     * image OR a ready video shows normally. The post's author is exempt (passed via $viewer) so they can watch the
     * "encoding" state on their own post. More in docs/internal/audit/FeedPost.md.
     *
     * @param  Builder<static>  $q
     */
    #[Scope]
    protected function publiclyReady(Builder $q, ?User $viewer = null): void
    {
        $q->where(function (Builder $q) use ($viewer): void {
            if ($viewer instanceof User) {
                $q->where('author_id', $viewer->id);
            }

            // Show if the post has no processing video at all...
            $q->orWhereNotExists(static function (QueryBuilder $sub): void {
                $sub->selectRaw('1')
                    ->from('post_media')
                    ->whereColumn('post_media.post_id', 'feed_posts.id')
                    ->where('post_media.kind', 'video')
                    ->where('post_media.processing_status', 'processing');
            })
                // ...or it has at least one ready media row to render.
                ->orWhereExists(function (QueryBuilder $sub): void {
                    $sub->selectRaw('1')
                        ->from('post_media')
                        ->whereColumn('post_media.post_id', 'feed_posts.id')
                        ->where('post_media.processing_status', 'ready');
                });
        });
    }

    /**
     * @param  Builder<static>  $q
     * @return Builder<static>
     */
    #[Scope]
    protected function visibleTo(Builder $q, ?User $viewer): Builder
    {
        if (! $viewer instanceof User) {
            return $q->where('visibility', 'public');
        }

        return $q->where(function (Builder $q) use ($viewer): void {
            $q->where('visibility', 'public')
                ->orWhere('author_id', $viewer->id)
                ->orWhere(function (Builder $q) use ($viewer): void {
                    $q->where('visibility', 'connections')
                        ->whereIn('author_id',
                            UserFollow::query()
                                ->where('follower_id', $viewer->id)
                                ->pluck('followed_id')
                        );
                });
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'link_preview' => 'array',
            'pinned_at' => 'datetime',
            'edited_at' => 'datetime',
            'moderated_at' => 'datetime',
            'published_at' => 'datetime',
            'moderation_score' => 'decimal:4',
        ];
    }

    /** @return list<string> */
    private function photoUrlsByType(string $type): array
    {
        if (! $this->relationLoaded('media')) {
            return [];
        }

        $urls = $this->media->where('photo_type', $type)->sortBy('position')->map(static fn (PostMedia $media): ?string => $media->url)->all();

        return array_values(array_filter($urls, is_string(...)));
    }
}
