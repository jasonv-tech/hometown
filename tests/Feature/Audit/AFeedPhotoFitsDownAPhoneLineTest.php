<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Social\FeedPost;
use App\Models\Social\PostMedia;
use App\Models\User;
use App\Services\Social\WebSizedImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Tests\TestCase;

/**
 * The feed was serving camera originals. 34 images, averaging 4.2 MB, the largest 6.4 MB, and 132 MB to open the page
 * once. The owner described it as "some are still blank and others are very very slow to load" and put it down to a bad
 * connection out where he was. More in docs/internal/audit/AFeedPhotoFitsDownAPhoneLineTest.md.
 */
final class AFeedPhotoFitsDownAPhoneLineTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_feed_gets_the_small_one(): void
    {
        $media = $this->photo(4032, 3024);
        $original = Storage::disk('public')->size($media->path);

        $this->get(route('post.media.show', ['token' => $media->access_token]))->assertOk();

        $media->refresh();
        $this->assertNotNull($media->thumbnail_path, 'no web-sized copy was made');
        $this->assertLessThan(
            $original,
            Storage::disk('public')->size($media->thumbnail_path),
            'the feed was handed something no smaller than the camera original',
        );

        $web = new ImageManager(new Driver)->read(Storage::disk('public')->get($media->thumbnail_path));
        $this->assertLessThanOrEqual(WebSizedImage::MAX_EDGE, max($web->width(), $web->height()));

        // WebP where the build has it, and the served type must match the
        // bytes or the phone renders a broken image instead of a fence.
        if (gd_info()['WebP Support'] ?? false) {
            $this->assertStringEndsWith('.webp', $media->thumbnail_path);
            $this->get(route('post.media.show', ['token' => $media->access_token]))
                ->assertHeader('content-type', 'image/webp');
        }
    }

    public function test_the_full_screen_viewer_still_gets_the_original(): void
    {
        $media = $this->photo(4032, 3024);

        $this->get(route('post.media.show', ['token' => $media->access_token, 'full' => 1]))
            ->assertOk()
            ->assertHeader('content-length', (string) Storage::disk('public')->size($media->path));
    }

    /** Generated once, then reused, the second viewer must not pay again. */
    public function test_it_is_made_once(): void
    {
        $media = $this->photo(4032, 3024);

        $this->get(route('post.media.show', ['token' => $media->access_token]))->assertOk();
        $first = Storage::disk('public')->lastModified(($media->refresh()->thumbnail_path ?? ''));
        $path = $media->thumbnail_path;

        $this->get(route('post.media.show', ['token' => $media->access_token]))->assertOk();

        $this->assertSame($path, $media->refresh()->thumbnail_path);
        $this->assertSame($first, Storage::disk('public')->lastModified(($path ?? '')));
    }

    /** A photo already small enough is not blown up to look worse. */
    public function test_a_small_photo_is_not_upscaled(): void
    {
        $media = $this->photo(800, 600);

        $this->get(route('post.media.show', ['token' => $media->access_token]))->assertOk();

        $web = new ImageManager(new Driver)->read(Storage::disk('public')->get(($media->refresh()->thumbnail_path ?? '')));
        $this->assertSame(800, $web->width());
    }

    /**
     * The resize must not become a way around the gate. thumbnail_url builds a
     * bare Storage::url(), so a derivative served that way would be a public
     * link to a photo this route is refusing.
     */
    public function test_a_held_photo_is_still_refused(): void
    {
        $media = $this->photo(4032, 3024, FeedPost::MODERATION_FLAGGED);

        $this->get(route('post.media.show', ['token' => $media->access_token]))->assertForbidden();
        $this->assertNull($media->refresh()->thumbnail_path, 'a copy was made of a photo nobody may see');
    }

    private function photo(int $w, int $h, string $postStatus = FeedPost::MODERATION_APPROVED): PostMedia
    {
        Storage::fake('public');

        $post = FeedPost::create([
            'author_id' => User::factory()->create()->id,
            'body' => '40 foot by 8 foot picket fence build',
            'moderation_status' => $postStatus,
        ]);

        // A photo the size a phone camera actually produces.
        $bytes = (string) new ImageManager(new Driver)->create($w, $h)->toJpeg(92);
        Storage::disk('public')->put($path = 'feed/original.jpg', $bytes);

        return PostMedia::create([
            'post_id' => $post->id, 'disk' => 'public', 'path' => $path,
            'mime_type' => 'image/jpeg', 'kind' => 'image',
            'moderation_status' => PostMedia::MODERATION_PENDING,
        ]);
    }
}
