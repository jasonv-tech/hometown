<?php

declare(strict_types=1);

namespace App\Models\Google;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * One Google review as the profile's owner reads it, kept 30 days from the last fetch and then purged.
 *
 * @property int $id
 * @property int $connection_id
 * @property string $google_review_id
 * @property int $star_rating
 * @property string|null $comment
 * @property string|null $reviewer_display_name
 * @property string|null $reviewer_photo_url
 * @property bool $is_anonymous
 * @property string|null $reply_comment
 * @property Carbon $google_create_time
 * @property Carbon $google_update_time
 * @property Carbon $fetched_at
 * @property Carbon $expires_at
 */
class GoogleReviewMirror extends Model
{
    public $timestamps = false;

    protected $table = 'google_review_mirror';

    protected $fillable = [
        'connection_id', 'google_review_id', 'star_rating', 'comment', 'reviewer_display_name', 'reviewer_photo_url', 'is_anonymous',
        'reply_comment', 'google_create_time', 'google_update_time', 'fetched_at', 'expires_at',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'star_rating' => 'integer', 'is_anonymous' => 'boolean', 'google_create_time' => 'datetime', 'google_update_time' => 'datetime',
            'fetched_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }
}
