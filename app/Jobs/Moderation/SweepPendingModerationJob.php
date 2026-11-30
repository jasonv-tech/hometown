<?php

declare(strict_types=1);

namespace App\Jobs\Moderation;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumTopic;
use App\Models\Social\FeedPost;
use App\Models\Social\PostComment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Half-hourly sweep that picks up content stuck in pending and dispatches ModerateContentJob for each: the pipeline
 * runs in batches rather than on every post.
 */
class SweepPendingModerationJob implements ShouldQueue
{
    use Queueable;

    public int $batchPerType = 200;

    public function handle(): void
    {
        foreach ([FeedPost::class, PostComment::class, ForumTopic::class, ForumPost::class] as $type) {
            $rows = $type::query()->awaitingModeration()->limit($this->batchPerType)->get();
            foreach ($rows as $row) {
                dispatch(new ModerateContentJob($row, $row->authorId()))->onQueue('moderation');
            }

            if ($rows->isNotEmpty()) {
                Log::info('[SweepPendingModeration] Dispatched', ['type' => $type, 'count' => $rows->count()]);
            }
        }
    }
}
