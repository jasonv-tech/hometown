<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;

class ChatAttachment extends Model
{
    use BelongsToUser;
    use HasUuids;

    protected $fillable = [
        'message_id',
        'user_id',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'width',
        'height',
        'thumbnail_path',
        'access_token',
        'token_expires_at',
        'metadata',
    ];

    protected $hidden = ['path', 'thumbnail_path', 'disk', 'access_token'];

    protected $appends = ['url', 'thumbnail_url'];

    // RELATIONSHIPS

    /** @return BelongsTo<ChatMessage, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'message_id');
    }

    public function regenerateAccessToken(): void
    {
        $this->update([
            'access_token' => Str::random(64),
            'token_expires_at' => now()->addDays(30),
        ]);
    }

    public function isExpired(): bool
    {
        return ($this->token_expires_at !== null) && $this->token_expires_at->isPast();
    }

    // STATIC CONFIGURATION
    /**
     * @return array<int, string>
     */
    public static function allowedMimeTypes(): array
    {
        return [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ];
    }

    public static function maxFileSize(): int
    {
        // 10MB
        return 10 * 1024 * 1024;
    }

    public static function maxFilesPerMessage(): int
    {
        return 5;
    }

    public static function thumbnailSize(): int
    {
        return 300;
    }

    public static function maxImageDimension(): int
    {
        return 2048;
    }

    /** @return Attribute<string, never> */
    protected function url(): Attribute
    {
        return Attribute::make(get: fn (): string => $this->generateSignedUrl($this->path));
    }

    /** @return Attribute<string, never> */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::make(get: function (): string {
            if ((($this->thumbnail_path ?? '') === '')) {
                return $this->url;
            }

            return $this->generateSignedUrl(($this->thumbnail_path ?? ''));
        });
    }

    // METHODS

    protected function generateSignedUrl(string $path): string
    {
        if ($this->disk === 's3') {
            return Storage::disk('s3')->temporaryUrl($path, now()->addHours(1));
        }

        // For local disk, use token-based route
        // Use portal route for web access (works for both web and API contexts)
        return route('portal.chat.attachment.show', [
            'token' => $this->access_token,
            'file' => basename($path),
        ]);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'metadata' => 'array',
            'token_expires_at' => 'datetime',
        ];
    }
}
