<?php

declare(strict_types=1);

namespace App\Services\Google;

use App\Models\Google\GoogleBusinessConnection;
use App\Models\Google\GoogleRatingSnapshot;
use App\Models\Google\GoogleReviewMirror;
use App\Support\Typed;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a connected profile's reviews as Google returns them, each for 30 days from its last fetch, and the
 * profile's own average and count. Nothing here filters by stars or averages reviews itself.
 */
final readonly class GoogleReviewMirrorService
{
    private const int KEEP_DAYS = 30;

    private const array STARS = ['ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5];

    public function __construct(private GoogleBusinessProfileService $google) {}

    /** Fetches every review and the rating; how many reviews the mirror holds after. */
    public function sync(GoogleBusinessConnection $connection): int
    {
        $answer = $this->google->reviews($connection);
        DB::transaction(function () use ($connection, $answer): void {
            foreach ($answer['reviews'] as $review) {
                $this->keep($connection, $review);
            }

            GoogleRatingSnapshot::query()->updateOrCreate(['connection_id' => $connection->id], [
                'average_rating' => round($answer['average'], 1), 'total_review_count' => $answer['total'],
                'fetched_at' => now(), 'expires_at' => now()->addDays(self::KEEP_DAYS),
            ]);
            $connection->forceFill(['last_sync_at' => now(), 'last_sync_error' => null])->save();
        });

        return $connection->reviews()->count();
    }

    /** One review fetched again after a push; one Google deleted leaves the mirror. */
    public function refresh(GoogleBusinessConnection $connection, string $reviewName): void
    {
        $review = $this->google->review($connection, $reviewName);
        if ($review === null) {
            $connection->reviews()->where('google_review_id', basename($reviewName))->delete();

            return;
        }

        $this->keep($connection, $review);
    }

    /** Deletes what is past its 30 days; how many rows went. */
    public function purgeExpired(): int
    {
        $reviews = GoogleReviewMirror::query()->where('expires_at', '<=', now())->delete();
        $snapshots = GoogleRatingSnapshot::query()->where('expires_at', '<=', now())->delete();

        return (is_int($reviews) ? $reviews : 0) + (is_int($snapshots) ? $snapshots : 0);
    }

    /** @param array<array-key, mixed> $review */
    private function keep(GoogleBusinessConnection $connection, array $review): void
    {
        $id = Typed::string($review['reviewId'] ?? basename(Typed::string($review['name'] ?? '')));
        if ($id === '') {
            return;
        }

        GoogleReviewMirror::query()->updateOrCreate(['connection_id' => $connection->id, 'google_review_id' => $id], [
            'star_rating' => self::STARS[Typed::string($review['starRating'] ?? '')] ?? 0,
            'comment' => is_string($review['comment'] ?? null) ? $review['comment'] : null,
            'reviewer_display_name' => data_get($review, 'reviewer.displayName'),
            'reviewer_photo_url' => data_get($review, 'reviewer.profilePhotoUrl'),
            'is_anonymous' => (bool) data_get($review, 'reviewer.isAnonymous', false),
            'reply_comment' => data_get($review, 'reviewReply.comment'),
            'google_create_time' => Date::parse(Typed::string($review['createTime'] ?? 'now')),
            'google_update_time' => Date::parse(Typed::string($review['updateTime'] ?? $review['createTime'] ?? 'now')),
            'fetched_at' => now(),
            'expires_at' => now()->addDays(self::KEEP_DAYS),
        ]);
    }
}
