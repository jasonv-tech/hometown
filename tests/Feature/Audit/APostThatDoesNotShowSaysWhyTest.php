<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Moderation\ModerateContentAction;
use App\Jobs\Moderation\ModerateContentJob;
use App\Models\Moderation\ModerationEvent;
use App\Models\Moderation\UserStrike;
use App\Models\Notification;
use App\Models\Social\FeedPost;
use App\Models\Social\PostMedia;
use App\Models\User;
use App\Services\Moderation\ModerationResult;
use App\Services\Moderation\ModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Expect;
use Tests\TestCase;

/**
 * A post that does not show says why: no empty frame for a photo moderation rejected, no post that silently stops
 * showing, and no week-long suspension for a pii finding.
 */
final class APostThatDoesNotShowSaysWhyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_rejected_photo_is_left_out_of_the_post(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $post = FeedPost::create([
            'author_id' => $author->id, 'body' => 'Cabinet doors', 'moderation_status' => FeedPost::MODERATION_APPROVED,
            'published_at' => now(), 'visibility' => 'public',
        ]);
        $this->photo($post, PostMedia::MODERATION_PENDING);
        $this->photo($post, PostMedia::MODERATION_REJECTED);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson("/api/social/posts/{$post->id}")
            ->assertOk()
            ->assertJsonCount(1, 'post.media');
    }

    public function test_a_rejected_post_is_its_authors_alone_and_draws_no_empty_frames(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $post = FeedPost::create([
            'author_id' => $author->id, 'body' => 'Kitchen', 'visibility' => 'public',
            'moderation_status' => FeedPost::MODERATION_REJECTED, 'moderation_reason' => 'pii_exposed',
        ]);
        $this->photo($post, PostMedia::MODERATION_PENDING);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson("/api/social/posts/{$post->id}")->assertNotFound();

        $this->actingAs($author, 'sanctum')
            ->getJson("/api/social/posts/{$post->id}")
            ->assertOk()
            ->assertJsonPath('post.moderation_status', FeedPost::MODERATION_REJECTED)
            ->assertJsonCount(0, 'post.media');

        $this->actingAs($author, 'sanctum')
            ->getJson("/api/social/users/{$author->id}/posts")
            ->assertOk()
            ->assertJsonPath('data.0.id', $post->id);
    }

    public function test_the_author_is_told_why_their_post_is_not_published(): void
    {
        [$author] = $this->rejectedForPii();

        $notice = Notification::where('receiver_id', $author->id)->where('type', 'post_not_published')->first();
        $this->assertNotNull($notice);
        $this->assertStringContainsString("a customer's details", (string) $notice->message);
    }

    public function test_a_customer_detail_in_a_photo_is_not_a_strike(): void
    {
        [$author] = $this->rejectedForPii();

        $this->assertSame(0, UserStrike::where('user_id', $author->id)->count());
    }

    /** Decided from the flags: the first reason to cross is not what got it rejected. */
    public function test_only_a_customer_detail_is_a_privacy_slip(): void
    {
        $this->assertTrue(ModerateContentJob::onlyAPrivacySlip(['pii_exposed']));
        $this->assertTrue(ModerateContentJob::onlyAPrivacySlip(['borderline:csam', 'pii_exposed']));
        $this->assertFalse(ModerateContentJob::onlyAPrivacySlip(['pii_exposed', 'nsfw']));
        $this->assertFalse(ModerateContentJob::onlyAPrivacySlip(['borderline:csam']));
        $this->assertFalse(ModerateContentJob::onlyAPrivacySlip([]));
    }

    private function photo(FeedPost $post, string $status): PostMedia
    {
        Storage::disk('public')->put($path = 'feed/'.uniqid().'.jpg', 'bytes');

        return PostMedia::create([
            'post_id' => $post->id, 'disk' => 'public', 'path' => $path,
            'mime_type' => 'image/jpeg', 'kind' => 'image', 'moderation_status' => $status,
        ]);
    }

    /**
     * @return array{User, FeedPost}
     */
    private function rejectedForPii(): array
    {
        $author = User::factory()->create();
        $post = FeedPost::create(['author_id' => $author->id, 'body' => 'Kitchen', 'moderation_status' => FeedPost::MODERATION_PENDING]);
        $moderation = $this->mock(ModerationService::class);
        Expect::on($moderation, 'isEnabled')->andReturn(true);
        Expect::on($moderation, 'moderateText')
            ->andReturn(new ModerationResult(
                action: ModerationEvent::ACTION_REJECTED,
                severity: ModerationEvent::SEVERITY_HIGH,
                classifications: [],
                flags: ['pii_exposed'],
                eventId: null,
                reason: 'pii_exposed',
            ));

        new ModerateContentJob($post, $author->id)->handle(resolve(ModerateContentAction::class));

        return [$author, $post];
    }
}
