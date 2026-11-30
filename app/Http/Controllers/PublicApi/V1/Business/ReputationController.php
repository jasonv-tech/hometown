<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\Google\GoogleBusinessConnection;
use App\Models\Google\GoogleReviewMirror;
use Illuminate\Http\JsonResponse;

/** GET /v1/reviews/google: the mirror of the company's Google reviews, attributed, empty when nothing is connected. */
final class ReputationController
{
    use ServesTheBusiness;

    public function __invoke(): JsonResponse
    {
        $connection = GoogleBusinessConnection::query()->where('company_id', $this->subject()->companyId)->whereNull('revoked_at')->first();
        $reviews = $connection === null ? (new GoogleReviewMirror)->newCollection() : $connection->reviews()->where('expires_at', '>', now())->latest('google_create_time')->limit(100)->get();

        return new JsonResponse([
            'object' => 'list',
            'rating' => $connection?->snapshot?->average_rating,
            'total' => $connection?->snapshot?->total_review_count,
            'attribution' => 'Reviews from Google',
            'data' => $reviews->map(fn (GoogleReviewMirror $review): array => [
                'id' => $review->google_review_id, 'object' => 'google_review', 'stars' => $review->star_rating, 'comment' => $review->comment,
                'reviewer' => $review->is_anonymous ? null : $review->reviewer_display_name, 'reply' => $review->reply_comment,
                'created_at' => $this->at($review->google_create_time),
            ])->values(),
            'has_more' => false,
        ]);
    }
}
