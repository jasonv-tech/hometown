<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToPost;
use App\Models\Concerns\Moderatable;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Throwable;

class PostMedia extends AbstractModel
{
    use BelongsToPost;
    use Moderatable;

    protected $table = 'post_media';

    /**
     * The mobile app consumes media via the serialized payload, so the
     * resolved URL (and the video poster) must ride along with every item.
     */
    protected $appends = ['url', 'thumbnail_url'];

    /** The showable() conditions on any query of media, such as the one an eager load hands over. */
    public static function keepShowable(QueryBuilder $media): void
    {
        $media->where(static fn (QueryBuilder $q): QueryBuilder => $q->whereNull('moderation_status')->orWhere('moderation_status', '!=', 'rejected'))
            // Nor anything in a post that was rejected whole: it would only ever draw empty frames, even for the author.
            ->whereExists(static fn (QueryBuilder $post): QueryBuilder => $post->from('feed_posts')->whereColumn('feed_posts.id', 'post_media.post_id')
                ->where('feed_posts.moderation_status', '!=', FeedPost::MODERATION_REJECTED));
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (self $media): void {
            if ((($media->access_token ?? '') === '')) {
                $media->access_token = Str::random(48);
            }
        });
    }

    /**
     * Media that can be shown: everything but what moderation rejected. A rejected photo is refused by post.media.show
     * (403), so a post that listed it would draw an empty frame with a camera in it. More in
     * docs/internal/audit/PostMedia.md.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function showable(Builder $query): void
    {
        self::keepShowable($query);
    }

    /** @return Attribute<string|null, never> */
    protected function url(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            if ($this->disk === 's3') {
                try {
                    return Storage::disk('s3')->temporaryUrl($this->path, now()->addMinutes(30));
                } catch (Throwable) {
                    return null;
                }
            }

            return route('post.media.show', ['token' => $this->access_token]);
        });
    }

    /** @return Attribute<string|null, never> */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            $thumbnail = Typed::filled($this->thumbnail_path);
            if ($thumbnail === null) {
                return null;
            }

            if ($this->disk === 's3') {
                try {
                    return Storage::disk('s3')->temporaryUrl($thumbnail, now()->addMinutes(30));
                } catch (Throwable) {
                    return null;
                }
            }

            return Storage::disk($this->disk)->url($thumbnail);
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'token_expires_at' => 'datetime',
            'moderated_at' => 'datetime',
            'published_at' => 'datetime',
            'duration_seconds' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }
}
