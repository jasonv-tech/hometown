<?php

declare(strict_types=1);

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class ForumPost extends ForumEntry
{
    protected $table = 'forum_posts';

    /** @return BelongsTo<ForumTopic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(ForumTopic::class, 'topic_id');
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_post_id');
    }

    /** @return HasMany<self, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_post_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_accepted_answer' => 'bool',
            'moderated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
