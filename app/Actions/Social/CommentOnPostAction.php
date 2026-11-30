<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Jobs\Moderation\ModerateContentJob;
use App\Models\Social\FeedPost;
use App\Models\Social\PostComment;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

final class CommentOnPostAction
{
    public function execute(User $author, FeedPost $post, string $body, ?int $parentCommentId = null): PostComment
    {
        return DB::transaction(function () use ($author, $post, $body, $parentCommentId): PostComment {
            $parent = ($parentCommentId ?? 0) !== 0 ? PostComment::find($parentCommentId) : null;
            $depth = $parent !== null ? min(3, $parent->depth + 1) : 0;
            $path = $parent !== null ? $parent->path : '';

            $comment = PostComment::create([
                'post_id' => $post->id,
                'parent_comment_id' => $parentCommentId,
                'author_id' => $author->id,
                'body' => $body,
                'depth' => $depth,
                'moderation_status' => PostComment::MODERATION_PENDING,
            ]);

            $comment->forceFill([
                'path' => $path === '' ? "/{$comment->id}" : "{$path}/{$comment->id}",
            ])->save();

            $post->increment('comments_count');
            if ($parent !== null) {
                $parent->increment('replies_count');
            }

            if (Typed::given(config('features.moderation_pipeline.enabled', false))) {
                dispatch(new ModerateContentJob($comment, $author->id))->onQueue('moderation')->afterCommit();
            } else {
                $comment->markApproved('moderation_disabled');
            }

            return $comment->refresh();
        });
    }
}
