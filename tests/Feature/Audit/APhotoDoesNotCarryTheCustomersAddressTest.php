<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Services\Social\IncomingPhoto;
use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Tests\TestCase;

/**
 * A photo of somebody's house, on a public national feed, with the coordinates of that house inside the file. The feed
 * wrote the camera file byte for byte, so 27 of the 94 photos already posted carry GPS EXIF. Anyone can save one and
 * read where the customer lives. More in docs/internal/audit/APhotoDoesNotCarryTheCustomersAddressTest.md.
 */
final class APhotoDoesNotCarryTheCustomersAddressTest extends TestCase
{
    public function test_the_coordinates_do_not_survive(): void
    {
        $stored = resolve(IncomingPhoto::class)->bytesFor($this->photoWithGps());

        $this->assertNull($this->gpsIn($stored), "a customer's home coordinates were stored in a public photo");
    }

    public function test_the_photo_itself_survives(): void
    {
        $stored = resolve(IncomingPhoto::class)->bytesFor($this->photoWithGps());
        $image = new ImageManager(new Driver)->read($stored);

        $this->assertGreaterThan(0, $image->width(), 'the photo was destroyed, not cleaned');
        $this->assertLessThanOrEqual(IncomingPhoto::MAX_EDGE, max($image->width(), $image->height()));
    }

    public function test_a_camera_original_stops_being_four_megabytes(): void
    {
        $file = $this->photoWithGps();
        $before = filesize((string) $file->getRealPath());
        $after = strlen(resolve(IncomingPhoto::class)->bytesFor($file));

        $this->assertLessThan($before, $after);
    }

    /** A photo already within the cap keeps its resolution. */
    public function test_a_smaller_photo_is_not_shrunk_further(): void
    {
        $stored = resolve(IncomingPhoto::class)->bytesFor($this->photoWithGps(1200, 900));

        $this->assertSame(1200, new ImageManager(new Driver)->read($stored)->width());
    }

    /**
     * Video goes through the same upload and must come out untouched, running an mp4 through an image library would
     * destroy it.
     */
    public function test_a_video_is_left_alone(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'vid').'.mp4';
        file_put_contents($path, $raw = random_bytes(2048));

        $out = resolve(IncomingPhoto::class)->bytesFor(
            new UploadedFile($path, 'clip.mp4', 'video/mp4', null, true),
        );

        $this->assertSame($raw, $out);
    }

    /** And something undecodable is stored as it came rather than lost. */
    public function test_an_unreadable_image_is_kept(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'bad').'.jpg';
        file_put_contents($path, $raw = 'this is not a jpeg');

        $out = resolve(IncomingPhoto::class)->bytesFor(
            new UploadedFile($path, 'broken.jpg', 'image/jpeg', null, true),
        );

        $this->assertSame($raw, $out);
    }

    /** A real JPEG carrying real GPS tags, built rather than fixtured. */
    private function photoWithGps(int $w = 4032, int $h = 3024): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'gps').'.jpg';
        file_put_contents($path, (string) new ImageManager(new Driver)->create($w, $h)->toJpeg(92));

        // APP1/Exif with a GPS IFD. Written by hand because the point is to
        // prove the pipeline removes what a phone actually attaches.
        $exif = $this->exifWithGps();
        $jpeg = file_get_contents($path);
        $jpeg = substr((string) $jpeg, 0, 2).$exif.substr((string) $jpeg, 2);
        file_put_contents($path, $jpeg);

        $this->assertNotEmpty(
            @data_get(exif_read_data($path, 'GPS', true), 'GPS.GPSLatitude'),
            'the fixture itself has no GPS, so this test would pass for the wrong reason',
        );

        return new UploadedFile($path, 'job.jpg', 'image/jpeg', null, true);
    }

    private function exifWithGps(): string
    {
        // TIFF header, one IFD entry pointing at a GPS IFD holding a latitude.
        $tiff = "MM\x00\x2a\x00\x00\x00\x08"
            ."\x00\x01"
            ."\x88\x25\x00\x04\x00\x00\x00\x01\x00\x00\x00\x1a"
            ."\x00\x00\x00\x00"
            ."\x00\x01"
            ."\x00\x02\x00\x05\x00\x00\x00\x03\x00\x00\x00\x30"
            ."\x00\x00\x00\x00"
            ."\x00\x00\x00\x1e\x00\x00\x00\x01"
            ."\x00\x00\x00\x22\x00\x00\x00\x01"
            ."\x00\x00\x1b\x58\x00\x00\x00\x64";

        $app1 = "Exif\x00\x00".$tiff;

        return "\xff\xe1".pack('n', strlen($app1) + 2).$app1;
    }

    private function gpsIn(string $bytes): mixed
    {
        $tmp = tempnam(sys_get_temp_dir(), 'out').'.jpg';
        file_put_contents($tmp, $bytes);
        $data = @exif_read_data($tmp, 'GPS', true);
        @unlink($tmp);

        return data_get($data, 'GPS.GPSLatitude');
    }
}
