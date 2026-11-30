<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Async;

use App\Services\Platform\PendingPhotos;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Photos wait encrypted under the estimate's id, come back in the order sent, and are deleted when read. */
final class PendingPhotosTest extends TestCase
{
    public function test_put_take_and_forget(): void
    {
        Storage::fake('local');
        $photos = new PendingPhotos;
        $urls = array_map(static fn (int $i): string => "data:image/png;base64,photo{$i}", range(0, 10));

        $photos->put('est_a', $urls);
        $photos->put('est_b', ['data:image/jpeg;base64,b']);

        $this->assertEqualsCanonicalizing(['est_a', 'est_b'], $photos->waiting());
        $this->assertStringNotContainsString('photo1', (string) Storage::disk('local')->get('platform/pending-photos/est_a/1'));
        $this->assertSame($urls, $photos->take('est_a'), 'photo 10 comes after photo 9, not after photo 1');
        $this->assertSame([], $photos->take('est_a'));
        $this->assertSame(['est_b'], $photos->waiting());

        $photos->forget('est_b');
        $this->assertSame([], $photos->waiting());
        $photos->put('../escape', ['data:x']);
        $this->assertTrue(Storage::disk('local')->exists('platform/pending-photos/escape/0'), 'an id never leaves the folder');
    }
}
