<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Jobs\Moderation\ModerateContentJob;
use App\Jobs\TranscodeVideoJob;
use App\Models\Social\FeedPost;
use App\Models\Social\Hashtag;
use App\Models\Social\PostMedia;
use App\Models\User;
use App\Services\Social\IncomingPhoto;
use App\Support\Typed;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A post on the feed with its photos and videos, tagged before and after so the feed can show a true comparison. It is
 * moderated before it is public; a video stays hidden from everyone but its author until it is transcoded.
 */
final class CreatePostAction
{
    private const array EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'video/mp4' => 'mp4', 'video/quicktime' => 'mov'];

    /**
     * @param  array<array-key, mixed>  $payload
     * @param  list<UploadedFile>  $uploadedFiles  media with no before or after tag
     * @param  list<UploadedFile>  $beforeFiles
     * @param  list<UploadedFile>  $afterFiles
     */
    public function execute(User $author, array $payload, array $uploadedFiles = [], array $beforeFiles = [], array $afterFiles = []): FeedPost
    {
        return DB::transaction(function () use ($author, $payload, $uploadedFiles, $beforeFiles, $afterFiles): FeedPost {
            $body = Typed::filled($payload['body'] ?? null);
            $post = new FeedPost;
            $post->fill($this->attributes($author, $payload, $body))->save();

            $hashtagIds = Hashtag::syncFromText($body);
            if ($hashtagIds !== []) {
                $post->hashtags()->sync($hashtagIds);
                Hashtag::query()->whereIn('id', $hashtagIds)->increment('posts_count');
            }

            $this->keepAll($post, $author, ['before' => $beforeFiles, 'after' => $afterFiles, 'general' => $uploadedFiles]);

            // A post from the Business API is always moderated, whatever the flag says; with the pipeline off the rest go out at once.
            if (Config::boolean('features.moderation_pipeline.enabled', false) || ($payload['origin'] ?? null) === 'api') {
                dispatch(new ModerateContentJob($post, $author->id))->onQueue('moderation')->afterCommit();
            } else {
                $post->markApproved('moderation_disabled');
            }

            return $post->refresh()->load(['media', 'hashtags']);
        });
    }

    /**
     * The post row, from what the author sent.
     *
     * @param  array<array-key, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attributes(User $author, array $payload, ?string $body): array
    {
        return [
            'author_id' => $author->id,
            'body' => $body,
            'body_html' => $body !== null ? e($body) : null,
            'type' => $payload['type'] ?? 'post',
            'visibility' => $payload['visibility'] ?? 'public',
            'parent_post_id' => $payload['parent_post_id'] ?? null,
            'original_post_id' => $payload['original_post_id'] ?? null,
            'language' => $payload['language'] ?? null,
            // Service and place for the before/after browse; without them, the business's own place keeps "nearby" working.
            'service_category' => $payload['service_category'] ?? null,
            'service_title' => $payload['service_title'] ?? null,
            'app_job_id' => $payload['app_job_id'] ?? null,
            'city' => $payload['city'] ?? $author->company?->address?->city,
            'state' => $payload['state'] ?? $author->company?->address?->state,
            'moderation_status' => FeedPost::MODERATION_PENDING,
            'via_api' => ($payload['origin'] ?? null) === 'api',
            'api_key_id' => $payload['api_key_id'] ?? null,
            'oauth_client_id' => $payload['oauth_client_id'] ?? null,
        ];
    }

    /**
     * Positions run on across the sets.
     *
     * @param  array<string, list<UploadedFile>>  $sets  by photo type
     */
    private function keepAll(FeedPost $post, User $author, array $sets): void
    {
        $position = 0;
        foreach ($sets as $photoType => $files) {
            foreach ($files as $file) {
                $position += $this->keep($post, $author, $file, $photoType, $position) ? 1 : 0;
            }
        }
    }

    /**
     * Writes one file and its row. The bytes are written directly: store() and storeAs() return false on this server
     * and leave a "0" path. A photo is the re-encoded one, which drops the GPS data and caps the size; the extension
     * comes from the client's name or the type, never from guessing.
     */
    private function keep(FeedPost $post, User $author, UploadedFile $file, string $photoType, int $position): bool
    {
        $disk = Config::string('filesystems.default', 'local');
        $mime = Typed::string($file->getMimeType());
        $extension = Typed::filled(strtolower($file->getClientOriginalExtension())) ?? (self::EXTENSIONS[$mime] ?? 'bin');
        $path = 'feed/'.$author->id.'/'.Str::uuid()->toString().'.'.$extension;
        $bytes = resolve(IncomingPhoto::class)->bytesFor($file);
        if (Storage::disk($disk)->put($path, $bytes) === false) {
            Log::error('[feed.store] write failed', ['path' => $path, 'disk' => $disk]);

            return false;
        }

        $isVideo = ! str_starts_with($mime, 'image/');
        $media = PostMedia::query()->create([
            'post_id' => $post->id,
            'disk' => $disk,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => strlen($bytes),
            'kind' => $isVideo ? 'video' : 'image',
            'photo_type' => $photoType,
            'position' => $position,
            'processing_status' => $isVideo ? 'processing' : 'ready',
            'moderation_status' => FeedPost::MODERATION_PENDING,
        ]);
        if ($isVideo) {
            // Transcoded once the post is committed, on the local disk or s3.
            dispatch(new TranscodeVideoJob($media->id))->onQueue('media')->afterCommit();
        }

        return true;
    }
}
