<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Models\Social\PostMedia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

/**
 * A feed photo at a size a phone can actually load. The feed was serving camera originals: 34 images averaging 4.2 MB,
 * the largest 6.4 MB, and 132 MB to open the page once. More in docs/internal/audit/WebSizedImage.md.
 */
class WebSizedImage
{
    /** Long edge, in pixels. A feed card is at most ~1200pt on a tablet. */
    public const int MAX_EDGE = 1600;

    public const int QUALITY = 80;

    /**
     * The stored path of the web-sized copy, or null if one cannot be made. Null is a working answer, not a failure:
     * the caller serves the original, which is slow but correct. A photo that will not decode is not a photo worth
     * losing.
     */
    public function pathFor(PostMedia $media): ?string
    {
        $disk = Storage::disk($media->disk);

        if ((($media->thumbnail_path ?? '') !== '') && $disk->exists(($media->thumbnail_path ?? ''))) {
            return $media->thumbnail_path;
        }

        if ($media->path === '' || ! $disk->exists($media->path)) {
            return null;
        }

        // Video posters are a different job and not this one's.
        if ($media->kind !== 'image' && $media->kind !== 'gif') {
            return null;
        }

        try {
            $image = new ImageManager(new Driver)->read($disk->get($media->path));

            // Only ever downwards. Upscaling a small photo wastes bytes to
            // make it blurrier.
            if (max($image->width(), $image->height()) > self::MAX_EDGE) {
                $image->scaleDown(self::MAX_EDGE, self::MAX_EDGE);
            }

            [$bytes, $ext] = $this->encode($image);

            $path = preg_replace('/\.[^.]+$/', '', $media->path).'_web.'.$ext;
            $disk->put($path, $bytes);

            $media->forceFill(['thumbnail_path' => $path])->saveQuietly();

            return $path;
        } catch (Throwable $throwable) {
            Log::warning('[WebSizedImage] could not resize; serving the original', [
                'media' => $media->id,
                'error' => $throwable->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * WebP, because it is another 37% off a file that is already 94% smaller, measured on these photos and not on a
     * benchmark. The app targets iOS 15.5 and WebP has decoded natively since iOS 14, so there is nobody left to break.
     * JPEG stays as the fallback for a GD build without it.
     *
     * @return array{string, string} the bytes and their extension
     */
    private function encode(ImageInterface $image): array
    {
        if (gd_info()['WebP Support'] ?? false) {
            try {
                return [(string) $image->toWebp(self::QUALITY), 'webp'];
            } catch (Throwable $e) {
                Log::warning('[WebSizedImage] webp failed, falling back to jpeg', ['error' => $e->getMessage()]);
            }
        }

        return [(string) $image->toJpeg(88), 'jpg'];
    }
}
