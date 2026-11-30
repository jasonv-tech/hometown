<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ChatThread;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The thread relation, written once for the models that share it. */
trait BelongsToThread
{
    /** @return BelongsTo<ChatThread, $this> */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class, 'thread_id');
    }
}
