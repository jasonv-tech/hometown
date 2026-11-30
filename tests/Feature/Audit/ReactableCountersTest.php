<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Forum\ForumCategory;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumTopic;
use App\Models\Social\FeedPost;
use App\Models\Social\Reaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReactableCountersTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_react_topic_endpoint_persists_reactions_count(): void
    {
        $user = $this->makeUser();
        $topic = $this->makeTopic($user);

        $this->actingAs($user)
            ->postJson('/api/forum/topics/'.$topic->id.'/reactions', ['kind' => 'like'])
            ->assertOk()
            ->assertJsonPath('reactions.like', 1);

        $this->assertSame(1, (int) $topic->refresh()->reactions_count);
    }

    public function test_double_react_does_not_inflate_count(): void
    {
        $user = $this->makeUser();
        $post = FeedPost::create(['author_id' => $user->id, 'body' => 'Hello']);

        $post->react($user, 'like');
        $post->react($user, 'like');

        $this->assertSame(1, (int) $post->refresh()->reactions_count);
        $this->assertSame(1, $post->reactions()->count());
    }

    public function test_unreact_is_symmetric(): void
    {
        $user = $this->makeUser();
        $post = FeedPost::create(['author_id' => $user->id, 'body' => 'Hello']);

        $post->react($user, 'love');
        $this->assertSame(1, (int) $post->refresh()->reactions_count);

        $this->assertTrue($post->unreact($user, 'love'));
        $this->assertSame(0, (int) $post->refresh()->reactions_count);

        $this->assertFalse($post->unreact($user, 'love'));
        $this->assertSame(0, (int) $post->refresh()->reactions_count);
    }

    public function test_unreact_with_zero_count_does_not_underflow(): void
    {
        $user = $this->makeUser();
        $post = FeedPost::create(['author_id' => $user->id, 'body' => 'Legacy']);

        Reaction::create([
            'user_id' => $user->id,
            'reactable_type' => $post->getMorphClass(),
            'reactable_id' => $post->id,
            'kind' => 'wow',
        ]);

        $this->assertTrue($post->unreact($user, 'wow'));
        $this->assertSame(0, (int) $post->refresh()->reactions_count);
    }

    public function test_react_increments_forum_post(): void
    {
        $user = $this->makeUser();
        $topic = $this->makeTopic($user);
        $post = ForumPost::create([
            'topic_id' => $topic->id,
            'author_id' => $user->id,
            'body' => 'Reply',
        ]);

        $post->react($user, 'helpful');

        $this->assertSame(1, (int) $post->refresh()->reactions_count);
    }

    private function makeUser(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'React',
            'last_name' => (string) $this->seq,
            'email' => 'react'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    private function makeTopic(User $author): ForumTopic
    {
        $category = ForumCategory::create([
            'slug' => 'general-'.$this->seq,
            'name' => 'General',
        ]);

        return ForumTopic::create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'title' => 'Topic',
            'slug' => 'topic-'.$this->seq,
            'body' => 'Body',
        ]);
    }
}
