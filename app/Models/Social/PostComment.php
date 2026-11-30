<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Contracts\Moderation\Moderated;
use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToAuthor;
use App\Models\Concerns\BelongsToPost;
use App\Models\Concerns\Moderatable;
use App\Models\Concerns\Reactable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class PostComment extends AbstractModel implements Moderated
{
    use BelongsToAuthor;
    use BelongsToPost;
    use Moderatable;
    use Reactable;
    use SoftDeletes;

    protected $table = 'post_comments';

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_comment_id');
    }

    /** @return HasMany<self, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_comment_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'moderated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
