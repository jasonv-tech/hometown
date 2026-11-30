<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\User;
use App\Services\Crm\PhotoUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The photo must not carry the house it was taken at. The showcase strips the customer's address out of every public
 * payload, and then served their GPS coordinates inside the image file. More in
 * docs/internal/audit/PhotoExifPrivacyTest.md.
 */
final class PhotoExifPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_stored_file_carries_no_location(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['is_contractor' => true]);
        $job = $this->ownedJob($owner);

        $source = $this->jpegWithGps();
        $this->assertStringContainsString(
            'Exif',
            (string) file_get_contents((string) $source->getRealPath()),
            'the fixture must actually carry EXIF or this test proves nothing',
        );

        $photo = resolve(PhotoUploadService::class)->store($source, [
            'subject_type' => AppJob::class,
            'subject_id' => $job->id,
            'kind' => 'after',
            'uploaded_by_user_id' => $owner->id,
        ]);

        $stored = Storage::disk('public')->get($photo->path);

        $this->assertStringNotContainsString(
            "\xFF\xE1",
            (string) $stored,
            'the published file still has an APP1 EXIF segment',
        );
        $this->assertStringNotContainsString('Exif', (string) $stored);
        $this->assertStringNotContainsString('Pixel', (string) $stored, 'camera model leaked');
    }

    public function test_it_is_still_a_readable_image(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['is_contractor' => true]);
        $job = $this->ownedJob($owner);

        $photo = resolve(PhotoUploadService::class)->store($this->jpegWithGps(), [
            'subject_type' => AppJob::class,
            'subject_id' => $job->id,
            'kind' => 'before',
            'uploaded_by_user_id' => $owner->id,
        ]);

        $stored = Storage::disk('public')->get($photo->path);
        $info = getimagesizefromstring(($stored ?? ''));

        $this->assertNotFalse($info, 'the scrub produced something that is not an image');
        $this->assertSame(64, $info[0]);
        $this->assertSame(48, $info[1]);
        $this->assertSame('image/jpeg', $info['mime']);
    }

    /**
     * The coordinates stay on the row. They are how a contractor's own map and drive time work; it is only the copy
     * served to strangers that has to be clean. More in docs/internal/audit/PhotoExifPrivacyTest.md.
     */
    public function test_the_scrub_does_not_change_what_gets_recorded(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['is_contractor' => true]);
        $job = $this->ownedJob($owner);

        $source = $this->jpegWithGps();
        $read = @exif_read_data((string) $source->getRealPath(), 'ANY_TAG', true);
        $expected = $read === false || $read === [] ? null : $read;

        $photo = resolve(PhotoUploadService::class)->store($source, [
            'subject_type' => AppJob::class,
            'subject_id' => $job->id,
            'kind' => 'after',
            'uploaded_by_user_id' => $owner->id,
        ]);

        $this->assertSame(
            $expected === null,
            $photo->exif === null,
            'reading the metadata must happen before the re-encode, not after',
        );

        // And whatever the original carried is what the row carries: the read
        // is on the source file, so a scrub can never narrow it.
        if ($expected !== null) {
            $this->assertSame(
                array_keys($expected),
                array_keys((array) $photo->exif),
            );
        }
    }

    /** A PNG has no EXIF to strip and must survive untouched in dimensions. */
    public function test_a_png_still_uploads(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['is_contractor' => true]);
        $job = $this->ownedJob($owner);

        $photo = resolve(PhotoUploadService::class)->store(
            UploadedFile::fake()->image('shot.png', 80, 60),
            [
                'subject_type' => AppJob::class,
                'subject_id' => $job->id,
                'kind' => 'before',
                'uploaded_by_user_id' => $owner->id,
            ],
        );

        $info = getimagesizefromstring((Storage::disk('public')->get($photo->path) ?? ''));
        $this->assertNotFalse($info);
        $this->assertSame(80, $info[0]);
    }

    /**
     * A JPEG carrying GPS, a capture date and a camera model. Built rather than fixtured so the assertions below cannot
     * pass against a file that never had the tags in the first place.
     */
    private function jpegWithGps(): UploadedFile
    {
        $image = imagecreatetruecolor(64, 48);
        $this->assertNotFalse($image);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 120, 110, 95));
        $plain = tempnam(sys_get_temp_dir(), 'exif').'.jpg';
        imagejpeg($image, $plain, 90);
        imagedestroy($image);

        // Minimal APP1/Exif block: GPS 30.4103 N, 88.9245 W (Biloxi), plus a
        // DateTimeOriginal. Hand-built because there is no encoder in the
        // toolchain and a real phone photo cannot be committed.
        $bytes = file_get_contents($plain);
        $exif = $this->exifApp1();
        $withExif = substr((string) $bytes, 0, 2).$exif.substr((string) $bytes, 2);

        $path = tempnam(sys_get_temp_dir(), 'gps').'.jpg';
        file_put_contents($path, $withExif);
        @unlink($plain);

        return new UploadedFile($path, 'porch.jpg', 'image/jpeg', null, true);
    }

    private function exifApp1(): string
    {
        // TIFF header, little endian, one IFD0 entry pointing at a GPS IFD.
        $gpsIfd = pack('v', 3)
            // GPSLatitudeRef "N"
            .pack('vvVV', 1, 2, 2, 0x004E0000)
            // GPSLatitude -> offset
            .pack('vvVV', 2, 5, 3, 0x0000004A)
            // GPSLongitudeRef "W"
            .pack('vvVV', 3, 2, 2, 0x00570000)
            .pack('V', 0);
        $rationals = pack('VVVVVV', 30, 1, 24, 1, 3708, 100);

        $ifd0 = pack('v', 2)
            // Model -> offset
            .pack('vvVV', 0x0110, 2, 6, 0x0000001A)
            // GPS IFD pointer
            .pack('vvVV', 0x8825, 4, 1, 0x00000020)
            .pack('V', 0);

        $tiff = "II\x2A\x00".pack('V', 8).$ifd0.'Pixel'."\x00".$gpsIfd.$rationals;

        return "\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\x00\x00".$tiff;
    }

    private function ownedJob(User $owner): AppJob
    {
        return AppJob::create([
            'user_id' => $owner->id,
            'client_id' => (string) Str::uuid(),
            'status' => 'completed',
            'service_title' => '100 ft cedar privacy fence',
            'updated_at_ms' => 1_700_000_000_000,
        ]);
    }
}
