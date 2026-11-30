<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PhotoKind;
use App\Models\Concerns\HasSubject;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Override;

class JobPhoto extends AbstractModel
{
    use HasSubject;

    protected $fillable = [
        'subject_type', 'subject_id',
        'kind', 'path', 'disk', 'thumb_path', 'showcase_path',
        'mime', 'bytes', 'taken_at',
        'latitude', 'longitude', 'exif',
        'uploaded_by_user_id', 'caption', 'ai_summary',
    ];

    /** @return BelongsTo<User, $this> */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    /** Where the app loads the photo from. */
    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /** The photo and every copy of it on disk: the file, its thumbnail and the one publishing to the showcase made. */
    public function deleteWithFiles(): void
    {
        foreach (array_filter([$this->path, $this->thumb_path, $this->showcase_path], static fn (?string $path): bool => $path !== null && $path !== '') as $path) {
            if (Storage::disk($this->disk)->exists($path)) {
                Storage::disk($this->disk)->delete($path);
            }
        }

        $this->delete();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'kind' => PhotoKind::class,
            'bytes' => 'integer',
            'taken_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'exif' => 'array',
        ];
    }
}
