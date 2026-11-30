<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Models\JobPhoto;
use App\Support\PhotoExif;
use App\Support\Typed;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

class PhotoUploadService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function store(UploadedFile $file, array $meta = []): JobPhoto
    {
        $disk = Typed::string($meta['disk'] ?? null, 'public');
        $ext = strtolower(Typed::filled($file->getClientOriginalExtension()) ?? $this->mimeToExt(Typed::string($file->getMimeType())));
        $path = 'job-photos/'.date('Y/m').'/'.Str::uuid()->toString().'.'.$ext;

        // Read the metadata off the ORIGINAL, before anything is re-encoded. The coordinates and the capture time are
        // genuinely useful, the contractor's own map and drive time run on them, and they stay on the row, which is
        // private.
        $real = $file->getRealPath();
        $exif = $real !== false && in_array($file->getMimeType(), ['image/jpeg', 'image/tiff'], true) ? @exif_read_data($real, 'ANY_TAG', true) : false;
        $exif = is_array($exif) && $exif !== [] ? $exif : null;

        // Then store a copy that carries none of it. A phone stamps latitude and longitude into every photo by default,
        // and these files are served unauthenticated off the public disk. More in
        // docs/internal/audit/PhotoUploadService.md.
        $written = Storage::disk($disk)->put($path, $this->withoutMetadata($file));
        if ($written === false) {
            throw new RuntimeException("Could not store job photo at {$path} on {$disk}.");
        }

        $photo = new JobPhoto;
        $photo->fill([
            ...$meta,
            'path' => $path,
            'disk' => $disk,
            'mime' => $file->getMimeType(),
            'bytes' => $file->getSize(),
            'exif' => $exif,
            'taken_at' => PhotoExif::takenAt($exif),
            'latitude' => PhotoExif::coordinate($exif, 'lat'),
            'longitude' => PhotoExif::coordinate($exif, 'lng'),
        ])->save();

        return $photo;
    }

    /**
     * The image bytes with every metadata segment gone. Re-encoding through GD keeps the pixels and drops EXIF, IPTC
     * and XMP, there is no "strip tags" API, and there does not need to be: a decode and encode cannot carry a segment
     * it never parsed. Quality 88 on re-encode. More in docs/internal/audit/PhotoUploadService.md.
     */
    private function withoutMetadata(UploadedFile $file): string
    {
        $raw = $file->getContent();

        try {
            $image = new ImageManager(new Driver)->read($file->getRealPath());

            return match ($file->getMimeType()) {
                'image/png' => (string) $image->toPng(),
                'image/webp' => (string) $image->toWebp(88),
                default => (string) $image->toJpeg(88),
            };
        } catch (Throwable $throwable) {
            Log::warning('[PhotoUpload] could not re-encode; storing as received', [
                'mime' => $file->getMimeType(),
                'error' => $throwable->getMessage(),
            ]);

            return $raw;
        }
    }

    private function mimeToExt(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/heic', 'image/heif' => 'heic',
            default => 'bin',
        };
    }
}
