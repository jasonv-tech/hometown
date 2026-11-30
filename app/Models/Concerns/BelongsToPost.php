<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Social\FeedPost;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The post relation, written once for the models that share it. */
trait BelongsToPost
{
    /** @return BelongsTo<FeedPost, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(FeedPost::class, 'post_id');
    }
}
