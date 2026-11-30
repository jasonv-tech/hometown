<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ChatAttachment;
use App\Models\ChatMessage;
use App\Models\User;
use App\Support\Typed;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use InvalidArgumentException;

class ChatImageService
{
    private readonly ImageManager $imageManager;

    private readonly string $disk;

    private string $basePath = 'chat-attachments';

    public function __construct()
    {
        $this->imageManager = new ImageManager(new Driver);
        $this->disk = config('filesystems.default') === 's3' ? 's3' : 'public';
    }

    /**
     * Process and store multiple images for a message
     *
     * @param  array<array-key, mixed>  $files
     * @return ChatAttachment[]
     */
    public function processImages(
        ChatMessage $message,
        array $files,
        ?User $user = null
    ): array {
        $attachments = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $attachment = $this->processImage($message, $file, $user);
            if ($attachment instanceof ChatAttachment) {
                $attachments[] = $attachment;
            }
        }

        return $attachments;
    }

    /**
     * Process a single image
     */
    public function processImage(
        ChatMessage $message,
        UploadedFile $file,
        ?User $user = null
    ): ?ChatAttachment {
        // Validate the file
        if (! $this->validateImage($file)) {
            throw new InvalidArgumentException('Invalid image file: '.$file->getClientOriginalName());
        }

        // Generate unique paths
        $hash = Str::random(32);
        $extension = (Typed::filled(strtolower($file->getClientOriginalExtension())) ?? 'jpg');
        $datePath = now()->format('Y/m');

        $originalPath = "{$this->basePath}/{$datePath}/{$hash}.{$extension}";
        $thumbnailPath = "{$this->basePath}/{$datePath}/{$hash}_thumb.{$extension}";

        // Read and process original image
        $image = $this->imageManager->read($file->getPathname());
        $originalDimensions = ['width' => $image->width(), 'height' => $image->height()];

        // Resize if exceeds max dimension
        $maxDim = ChatAttachment::maxImageDimension();
        if ($image->width() > $maxDim || $image->height() > $maxDim) {
            $image->scaleDown($maxDim, $maxDim);
        }

        // Encode and store original
        $encodedImage = $this->encodeImage($image, ($file->getMimeType() ?? ''));
        Storage::disk($this->disk)->put($originalPath, $encodedImage);

        // Create and store thumbnail
        $thumbnail = $this->imageManager->read($file->getPathname());
        $thumbSize = ChatAttachment::thumbnailSize();
        $thumbnail->cover($thumbSize, $thumbSize);
        $encodedThumbnail = $this->encodeImage($thumbnail, ($file->getMimeType() ?? ''), 80);
        Storage::disk($this->disk)->put($thumbnailPath, $encodedThumbnail);

        // Create database record
        return ChatAttachment::create([
            'message_id' => $message->id,
            'user_id' => $user?->id,
            'disk' => $this->disk,
            'path' => $originalPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'width' => $image->width(),
            'height' => $image->height(),
            'thumbnail_path' => $thumbnailPath,
            'access_token' => Str::random(64),
            'token_expires_at' => now()->addDays(30),
            'metadata' => [
                'original_dimensions' => $originalDimensions,
                'processed_at' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * Validate an image file
     */
    public function validateImage(UploadedFile $file): bool
    {
        // Verify real MIME type (not just extension)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMimeType = $finfo->file($file->getPathname());

        if (! in_array($realMimeType, ChatAttachment::allowedMimeTypes(), true)) {
            return false;
        }

        // Verify file size
        if ($file->getSize() > ChatAttachment::maxFileSize()) {
            return false;
        }

        // Verify it's a valid image
        $imageInfo = @getimagesize($file->getPathname());

        return $imageInfo !== false;
    }

    /**
     * Get file content for download/display
     */
    public function getFileContent(ChatAttachment $attachment, bool $thumbnail = false): ?string
    {
        $path = $thumbnail ? ($attachment->thumbnail_path ?? $attachment->path) : $attachment->path;

        if (! Storage::disk($attachment->disk)->exists($path)) {
            return null;
        }

        return Storage::disk($attachment->disk)->get($path);
    }

    /**
     * Encode image based on MIME type
     */
    private function encodeImage(ImageInterface $image, string $mimeType, int $quality = 85): string
    {
        return match ($mimeType) {
            'image/png' => $image->toPng()->toString(),
            'image/gif' => $image->toGif()->toString(),
            'image/webp' => $image->toWebp($quality)->toString(),
            default => $image->toJpeg($quality)->toString(),
        };
    }
}
