<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\Google\GoogleBusinessConnection;
use App\Models\Google\GoogleReviewMirror;
use App\Models\User;
use App\Services\Google\GoogleBusinessProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** The pro's Google reviews: connect with consent, read the mirror, and disconnect, which purges it at once. */
final class GoogleReviewsConnectionController extends Controller
{
    public function connect(Request $request, GoogleBusinessProfileService $google): JsonResponse
    {
        Validator::validate($request->all(), ['consent' => ['accepted']]);
        $user = $this->pro($request);
        $nonce = Str::random(40);
        Cache::put('google-business-nonce:'.$nonce, $user->id, now()->addMinutes(15));
        $state = Crypt::encryptString((string) json_encode(['nonce' => $nonce, 'ip' => $request->ip(), 'version' => config('services.google.business_consent_version')]));

        return response()->json(['auth_url' => $google->authUrl($state)]);
    }

    public function show(Request $request): JsonResponse
    {
        $connection = $this->connection($this->pro($request));
        if (! $connection instanceof GoogleBusinessConnection) {
            return response()->json(['data' => ['connected' => false]]);
        }

        $snapshot = $connection->snapshot;

        return response()->json(['data' => [
            'connected' => true,
            'last_sync_at' => $connection->last_sync_at?->toIso8601String(),
            'error' => $connection->last_sync_error,
            'rating' => $snapshot?->average_rating,
            'total' => $snapshot?->total_review_count,
            'reviews' => $connection->reviews()->latest('google_create_time')->limit(50)->get()->map(static fn (GoogleReviewMirror $review): array => [
                'id' => $review->google_review_id, 'stars' => $review->star_rating, 'comment' => $review->comment,
                'reviewer' => $review->is_anonymous ? null : $review->reviewer_display_name, 'photo_url' => $review->is_anonymous ? null : $review->reviewer_photo_url,
                'reply' => $review->reply_comment, 'created_at' => $review->google_create_time->toIso8601String(),
            ])->values()->all(),
        ]]);
    }

    public function destroy(Request $request, GoogleBusinessProfileService $google): JsonResponse
    {
        $connection = $this->connection($this->pro($request));
        if ($connection instanceof GoogleBusinessConnection) {
            $google->revoke($connection);
            DB::transaction(static function () use ($connection): void {
                $connection->reviews()->delete();
                $connection->snapshot()->delete();
                $connection->delete();
            });
        }

        return response()->json(['data' => ['connected' => false]]);
    }

    private function pro(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->company !== null, 403);

        return $user;
    }

    private function connection(User $user): ?GoogleBusinessConnection
    {
        return GoogleBusinessConnection::query()->where('company_id', $user->company?->id)->whereNull('revoked_at')->first();
    }
}
