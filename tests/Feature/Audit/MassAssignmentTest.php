<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Social\FeedPost;
use App\Models\User;
use App\Services\Social\ProfileService;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_update_ignores_counter_and_foreign_keys(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Sanctum::actingAs($user);

        $this->patchJson('/api/social/me/profile', [
            'headline' => 'Master plumber',
            'profile_views_count' => 9999,
            'user_id' => $other->id,
            'last_seen_at' => '2020-01-01 00:00:00',
        ])->assertOk();

        $this->assertDatabaseHas('profile_extras', [
            'user_id' => $user->id,
            'headline' => 'Master plumber',
            'profile_views_count' => 0,
        ]);
        $this->assertDatabaseMissing('profile_extras', ['user_id' => $other->id]);
    }

    public function test_profile_extra_rejects_mass_assignment_of_protected_fields(): void
    {
        $user = User::factory()->create();

        $this->expectException(MassAssignmentException::class);

        resolve(ProfileService::class)->updateExtra($user, ['profile_views_count' => 9999]);
    }

    public function test_report_store_cannot_set_status_or_reporter(): void
    {
        $author = User::factory()->create();
        $reporter = User::factory()->create();
        $other = User::factory()->create();

        $post = FeedPost::create([
            'author_id' => $author->id,
            'body' => 'hello',
            'type' => 'post',
            'visibility' => 'public',
            'moderation_status' => FeedPost::MODERATION_APPROVED,
        ]);

        Sanctum::actingAs($reporter);

        $this->postJson('/api/moderation/reports', [
            'reportable_kind' => 'feed_post',
            'reportable_id' => $post->id,
            'reason_code' => 'spam',
            'status' => 'dismissed',
            'reporter_id' => $other->id,
            'resolved_at' => now()->toDateTimeString(),
        ])->assertCreated();

        $this->assertDatabaseHas('content_reports', [
            'reportable_id' => $post->id,
            'reporter_id' => $reporter->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseMissing('content_reports', ['reporter_id' => $other->id]);
    }

    public function test_feed_post_create_ignores_moderation_fields(): void
    {
        Queue::fake();
        config(['features.moderation_pipeline.enabled' => true]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/social/posts', [
            'body' => 'fresh work',
            'moderation_status' => 'approved',
            'reactions_count' => 500,
            'author_id' => $user->id + 100,
        ])->assertCreated();

        $this->assertDatabaseHas('feed_posts', [
            'author_id' => $user->id,
            'body' => 'fresh work',
            'moderation_status' => 'pending',
            'reactions_count' => 0,
        ]);
    }
}
