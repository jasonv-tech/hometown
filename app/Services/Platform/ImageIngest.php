<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Exceptions\PublicApi\Problem;
use finfo;

/**
 * Photos arrive as JSON base64 ({data, mime}). The type is read from the bytes,
 * never from what the client says; each photo
 * becomes a data URL for the describer, and only its hash and size are kept.
 */
final class ImageIngest
{
    /**
     * @param  list<array{data?: string, mime?: string}>  $json
     * @return array{urls: list<string>, kept: list<array{sha256: string, mime: string, bytes: int}>}
     */
    public function read(array $json): array
    {
        $blobs = [];
        foreach ($json as $i => $image) {
            $bytes = base64_decode((string) ($image['data'] ?? ''), true);
            if ($bytes === false || $bytes === '') {
                throw Problem::make('validation_failed', 'Each image is base64 in data.', "input.images.{$i}.data", extra: ['errors' => [['param' => "input.images.{$i}.data", 'code' => 'invalid', 'detail' => 'Not base64.']]]);
            }

            $blobs[] = $bytes;
        }

        if (count($blobs) > (int) config('platform.images.max')) {
            throw Problem::make('validation_failed', 'At most '.config('platform.images.max').' images.', 'input.images', extra: ['errors' => [['param' => 'input.images', 'code' => 'max', 'detail' => 'Too many images.']]]);
        }

        $urls = [];
        $kept = [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($blobs as $i => $bytes) {
            $mime = $this->mimeOf($finfo, $bytes, $i);
            $urls[] = 'data:'.$mime.';base64,'.base64_encode($bytes);
            $kept[] = ['sha256' => hash('sha256', $bytes), 'mime' => $mime, 'bytes' => strlen($bytes)];
        }

        return ['urls' => $urls, 'kept' => $kept];
    }

    /** The image's type, refused when it is too large or not one the engine reads. */
    private function mimeOf(finfo $finfo, string $bytes, int $i): string
    {
        if (strlen($bytes) > (int) config('platform.images.max_bytes')) {
            throw Problem::make('payload_too_large', 'Each image is at most 5 MB.', "input.images.{$i}");
        }

        $mime = (string) $finfo->buffer($bytes);
        if (! in_array($mime, (array) config('platform.images.mimes'), true)) {
            throw Problem::make('unsupported_media_type', "Images are JPEG, PNG or WebP; this one is {$mime}.", "input.images.{$i}");
        }

        return $mime;
    }
}
