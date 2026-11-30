<?php

declare(strict_types=1);

namespace App\Services\Google;

use App\Models\Google\GoogleBusinessConnection;
use App\Support\Typed;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Google Business Profile for one connected company: the consent screen, the tokens, its locations, its reviews and
 * the Pub/Sub notifications for new and updated reviews. Every call carries the owner's own token.
 */
final class GoogleBusinessProfileService
{
    public const string SCOPE = 'https://www.googleapis.com/auth/business.manage';

    /** The consent screen, asking for offline access so the reviews keep syncing. */
    public function authUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.business_redirect'),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    /** @return array{refresh_token: string, access_token: string, scope: string} */
    public function exchange(string $code): array
    {
        $tokens = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code, 'client_id' => config('services.google.client_id'), 'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => config('services.google.business_redirect'), 'grant_type' => 'authorization_code',
        ])->throw();
        $refresh = $tokens->json('refresh_token');
        if (! is_string($refresh) || $refresh === '') {
            throw new RuntimeException('Google gave no refresh token.');
        }

        return ['refresh_token' => $refresh, 'access_token' => Typed::string($tokens->json('access_token')), 'scope' => Typed::string($tokens->json('scope'))];
    }

    /** @return list<array{account: string, location: string, title: string, place_id: string|null}> the locations the token can manage */
    public function locations(string $accessToken): array
    {
        $found = [];
        foreach ((array) Http::withToken($accessToken)->timeout(15)->get('https://mybusinessaccountmanagement.googleapis.com/v1/accounts')->throw()->json('accounts', []) as $account) {
            $name = Typed::string(data_get($account, 'name'));
            $locations = Http::withToken($accessToken)->timeout(15)->get("https://mybusinessbusinessinformation.googleapis.com/v1/{$name}/locations", ['readMask' => 'name,title,metadata'])->throw()->json('locations', []);
            foreach ((array) $locations as $location) {
                $found[] = ['account' => $name, 'location' => Typed::string(data_get($location, 'name')), 'title' => Typed::string(data_get($location, 'title')), 'place_id' => Typed::stringOrNull(data_get($location, 'metadata.placeId'))];
            }
        }

        return $found;
    }

    /** @return array{reviews: list<array<string, mixed>>, average: float, total: int} every review of the location, newest first */
    public function reviews(GoogleBusinessConnection $connection): array
    {
        $reviews = [];
        $page = null;
        do {
            $answer = $this->client($connection)->get($this->reviewsPath($connection), array_filter(['pageSize' => 50, 'pageToken' => $page], static fn (mixed $v): bool => $v !== null))->throw();
            $reviews = [...$reviews, ...array_map(Typed::keyed(...), array_values(array_filter((array) $answer->json('reviews', []), is_array(...))))];
            $page = $answer->json('nextPageToken');
        } while (is_string($page) && $page !== '' && count($reviews) < 1000);

        return ['reviews' => $reviews, 'average' => Typed::float($answer->json('averageRating') ?? 0), 'total' => Typed::int($answer->json('totalReviewCount') ?? count($reviews))];
    }

    /** @return array<string, mixed>|null one review by its resource name, null when it is gone */
    public function review(GoogleBusinessConnection $connection, string $reviewName): ?array
    {
        $answer = $this->client($connection)->get('https://mybusiness.googleapis.com/v4/'.$reviewName);
        if ($answer->status() === 404) {
            return null;
        }

        $review = $answer->throw()->json();

        return is_array($review) ? Typed::keyed($review) : null;
    }

    /** Sends new and updated reviews of the account to the Pub/Sub topic. */
    public function subscribe(GoogleBusinessConnection $connection, string $topic): void
    {
        $this->client($connection)->patch("https://mybusinessnotifications.googleapis.com/v1/{$connection->google_account_name}/notificationSetting?updateMask=notificationTypes,pubsubTopic", [
            'name' => $connection->google_account_name.'/notificationSetting',
            'pubsubTopic' => $topic,
            'notificationTypes' => ['NEW_REVIEW', 'UPDATED_REVIEW'],
        ])->throw();
    }

    /** Ends the grant at Google; a token Google already forgot counts as revoked. */
    public function revoke(GoogleBusinessConnection $connection): void
    {
        Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/revoke', ['token' => $connection->refresh_token_encrypted]);
    }

    private function client(GoogleBusinessConnection $connection): PendingRequest
    {
        $token = Cache::remember('google-business-token:'.$connection->id, now()->addMinutes(50), static function () use ($connection): string {
            $answer = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'), 'client_secret' => config('services.google.client_secret'),
                'refresh_token' => $connection->refresh_token_encrypted, 'grant_type' => 'refresh_token',
            ])->throw();

            return Typed::string($answer->json('access_token'));
        });

        return Http::withToken($token)->timeout(20)->acceptJson();
    }

    private function reviewsPath(GoogleBusinessConnection $connection): string
    {
        return 'https://mybusiness.googleapis.com/v4/'.$connection->google_account_name.'/'.$connection->google_location_name.'/reviews';
    }
}
