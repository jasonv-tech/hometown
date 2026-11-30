<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social\FeedPost;
use App\Models\Social\PostShare;
use App\Models\User;

final class SharePostAction
{
    public function execute(User $user, FeedPost $post, ?string $commentary = null): PostShare
    {
        $share = PostShare::create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'commentary' => $commentary,
        ]);

        $post->increment('shares_count');

        return $share;
    }
}
