<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Typed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * GET /public/google-reviews: Hometown's rating and the reviews Google picks, read from Places API (New) on each
 * request, as its policy asks: nothing is stored, each review links to its author, and the order is Google's.
 */
final class GoogleReviewsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $placeId = (string) config('services.google.place_id', '');
        $key = (string) config('services.google.maps_api_key', '');
        $empty = ['reviews' => [], 'rating' => null, 'total' => 0, 'maps_url' => null, 'fetched_at' => now()->toIso8601String()];
        if ($placeId === '' || $key === '') {
            return response()->json($empty);
        }

        try {
            $response = Http::timeout(8)->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'reviews,rating,userRatingCount,googleMapsUri',
            ])->get('https://places.googleapis.com/v1/places/'.rawurlencode($placeId));
        } catch (ConnectionException) {
            return response()->json($empty);
        }

        if ($response->failed()) {
            Log::warning('Google Places did not answer for the reviews widget', ['status' => $response->status()]);

            return response()->json($empty);
        }

        $reviews = [];
        foreach ((array) $response->json('reviews', []) as $review) {
            $reviews[] = [
                'name' => Typed::string(data_get($review, 'authorAttribution.displayName', '')),
                'author_url' => data_get($review, 'authorAttribution.uri'),
                'photo_url' => data_get($review, 'authorAttribution.photoUri'),
                'rating' => Typed::int(data_get($review, 'rating', 0)),
                'text' => Typed::string(data_get($review, 'text.text', data_get($review, 'originalText.text', ''))),
                'when' => Typed::string(data_get($review, 'relativePublishTimeDescription', '')),
                'review_url' => data_get($review, 'googleMapsUri'),
            ];
        }

        return response()->json([
            'reviews' => $reviews,
            'rating' => is_numeric($response->json('rating')) ? round((float) $response->json('rating'), 1) : null,
            'total' => Typed::int($response->json('userRatingCount', 0)),
            'maps_url' => $response->json('googleMapsUri'),
            'fetched_at' => now()->toIso8601String(),
        ], 200, ['Cache-Control' => 'no-store']);
    }
}
