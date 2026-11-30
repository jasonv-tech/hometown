<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Social\FeedPost;
use App\Models\Social\PostMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * One post, two photos, and only one of them can be allowed out. More in
 * docs/internal/audit/ARejectedPhotoStaysDownTest.md.
 */
final class ARejectedPhotoStaysDownTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_screenshot_stays_down_while_the_spa_goes_up(): void
    {
        $post = $this->feedPost(FeedPost::MODERATION_APPROVED);

        $spa = $this->photo($post, PostMedia::MODERATION_PENDING);
        $screenshot = $this->photo($post, PostMedia::MODERATION_REJECTED);

        $this->get(route('post.media.show', ['token' => $spa->access_token]))
            ->assertOk();

        $this->get(route('post.media.show', ['token' => $screenshot->access_token]))
            ->assertForbidden();
    }

    /**
     * The inheritance has to survive, or the feed goes back to grey boxes: a
     * pending photo in an approved post is the normal case, not the exception.
     */
    public function test_an_unjudged_photo_still_rides_on_its_post(): void
    {
        $post = $this->feedPost(FeedPost::MODERATION_APPROVED);

        $this->get(route('post.media.show', ['token' => $this->photo($post, PostMedia::MODERATION_PENDING)->access_token]))
            ->assertOk();
    }

    public function test_a_held_post_shows_nothing(): void
    {
        $post = $this->feedPost(FeedPost::MODERATION_FLAGGED);

        $this->get(route('post.media.show', ['token' => $this->photo($post, PostMedia::MODERATION_PENDING)->access_token]))
            ->assertForbidden();
    }

    /** And a photo cleared on its own merits shows even if its post is held. */
    public function test_an_approved_photo_survives_a_held_post(): void
    {
        $post = $this->feedPost(FeedPost::MODERATION_FLAGGED);

        $this->get(route('post.media.show', ['token' => $this->photo($post, PostMedia::MODERATION_APPROVED)->access_token]))
            ->assertOk();
    }

    private function feedPost(string $status): FeedPost
    {
        Storage::fake('public');

        return FeedPost::create([
            'author_id' => User::factory()->create()->id,
            'body' => 'Swim spa cleaning and chemical treatment',
            'moderation_status' => $status,
        ]);
    }

    private function photo(FeedPost $post, string $status): PostMedia
    {
        Storage::disk('public')->put($path = 'feed/'.uniqid().'.jpg', 'bytes');

        return PostMedia::create([
            'post_id' => $post->id,
            'disk' => 'public',
            'path' => $path,
            'mime_type' => 'image/jpeg',
            'kind' => 'image',
            'moderation_status' => $status,
        ]);
    }
}
