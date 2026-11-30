<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social\FeedPost;
use App\Models\Social\PostView;
use App\Models\User;
use Illuminate\Support\Facades\Date;

final class RecordPostViewAction
{
    public function execute(FeedPost $post, ?User $viewer, ?string $ipHash = null): void
    {
        PostView::create([
            'post_id' => $post->id,
            'viewer_id' => $viewer?->id,
            'viewer_ip_hash' => $ipHash,
            'seen_at' => Date::now(),
        ]);
        $post->increment('views_count');
    }
}
