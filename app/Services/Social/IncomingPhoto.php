<?php

declare(strict_types=1);

namespace App\Services\Social;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/** What actually gets written to disk when somebody posts a job photo. More in docs/internal/audit/IncomingPhoto.md. */
class IncomingPhoto
{
    /** Long edge, in pixels, for the stored original. */
    public const int MAX_EDGE = 2560;

    public const int QUALITY = 90;

    /**
     * The bytes to store. Anything that is not a still image, video above all, comes back untouched: transcoding is a
     * different job with a different pipeline, and silently re-encoding an mp4 through an image library would destroy
     * it. More in docs/internal/audit/IncomingPhoto.md.
     */
    public function bytesFor(UploadedFile $file): string
    {
        $raw = (string) $file->get();
        $mime = (string) $file->getMimeType();

        if (! str_starts_with($mime, 'image/') || $mime === 'image/gif') {
            return $raw;
        }

        try {
            $image = new ImageManager(new Driver)->read($raw);

            if (max($image->width(), $image->height()) > self::MAX_EDGE) {
                $image->scaleDown(self::MAX_EDGE, self::MAX_EDGE);
            }

            return match ($mime) {
                'image/png' => (string) $image->toPng(),
                'image/webp' => (string) $image->toWebp(self::QUALITY),
                default => (string) $image->toJpeg(self::QUALITY),
            };
        } catch (Throwable $throwable) {
            Log::warning('[IncomingPhoto] could not re-encode; storing as received', [
                'mime' => $mime,
                'error' => $throwable->getMessage(),
            ]);

            return $raw;
        }
    }
}
