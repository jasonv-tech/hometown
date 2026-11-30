<?php

declare(strict_types=1);

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class ForumTopic extends ForumEntry
{
    protected $table = 'forum_topics';

    /** @return BelongsTo<ForumCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ForumCategory::class, 'category_id');
    }

    /** @return HasMany<ForumPost, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'topic_id');
    }

    /** @return BelongsTo<ForumPost, $this> */
    public function acceptedAnswer(): BelongsTo
    {
        return $this->belongsTo(ForumPost::class, 'accepted_post_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_pinned' => 'bool',
            'is_locked' => 'bool',
            'last_activity_at' => 'datetime',
            'moderated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
