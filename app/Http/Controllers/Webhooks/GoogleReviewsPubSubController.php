<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\Google\RefreshGoogleReviewJob;
use App\Models\Google\GoogleBusinessConnection;
use App\Services\Google\PubSubPushVerifier;
use App\Support\Typed;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** POST /api/webhooks/google/reviews: Pub/Sub says a review is new or changed; the job reads it from Google. */
final class GoogleReviewsPubSubController extends Controller
{
    public function __invoke(Request $request, PubSubPushVerifier $verifier): Response
    {
        $check = $verifier->check($request);
        if ($check !== 'ok') {
            return response('', $check === 'forbidden' ? 403 : 401);
        }

        $message = json_decode((string) base64_decode($request->string('message.data', '')->toString(), true), true);
        $location = is_array($message) ? Typed::string($message['location'] ?? '') : '';
        $review = is_array($message) ? Typed::string($message['review'] ?? '') : '';
        $connection = $location === '' ? null : GoogleBusinessConnection::query()->whereNull('revoked_at')
            ->get()->first(static fn (GoogleBusinessConnection $c): bool => str_ends_with($location, $c->google_location_name));
        if (! $connection instanceof GoogleBusinessConnection || $review === '') {
            return response('', 202);
        }

        dispatch(new RefreshGoogleReviewJob($connection->id, $review));

        return response('', 204);
    }
}
