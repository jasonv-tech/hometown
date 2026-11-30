<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Jobs\Google\SyncGoogleReviewsJob;
use App\Models\Google\GoogleBusinessConnection;
use App\Models\User;
use App\Services\Google\GoogleBusinessProfileService;
use App\Support\Typed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;
use Throwable;

/**
 * GET /auth/google/business/callback: Google sends the pro back here after consent. The state proves who started
 * it and when; the connection keeps the consent's version, IP and time, and the first sync starts at once.
 */
final class GoogleBusinessCallbackController extends Controller
{
    public function __invoke(Request $request, GoogleBusinessProfileService $google): View
    {
        try {
            $state = json_decode(Crypt::decryptString($request->string('state', '')->toString()), true);
        } catch (Throwable) {
            $state = null;
        }

        $userId = is_array($state) ? Cache::pull('google-business-nonce:'.Typed::string($state['nonce'] ?? '')) : null;
        $user = is_int($userId) ? User::query()->find($userId) : null;
        if (! is_array($state) || ! $user instanceof User || $user->company === null || ! is_string($request->query('code'))) {
            return view('web.consent.google-business', ['ok' => false]);
        }

        $tokens = $google->exchange($request->query('code'));
        $location = $google->locations($tokens['access_token'])[0] ?? null;
        if ($location === null) {
            return view('web.consent.google-business', ['ok' => false, 'reason' => 'no_location']);
        }

        $connection = GoogleBusinessConnection::query()->updateOrCreate(['company_id' => $user->company->id], [
            'user_id' => $user->id, 'google_account_name' => $location['account'], 'google_location_name' => $location['location'],
            'place_id' => $location['place_id'], 'refresh_token_encrypted' => $tokens['refresh_token'], 'scopes_granted' => $tokens['scope'],
            'consent_text_version' => Typed::string($state['version'] ?? ''), 'consent_ip' => Typed::string($state['ip'] ?? $request->ip()),
            'consented_at' => now(), 'revoked_at' => null, 'notifications_topic' => config('services.google.pubsub_topic'),
        ]);
        $topic = config('services.google.pubsub_topic');
        if (is_string($topic) && $topic !== '') {
            rescue(static fn () => $google->subscribe($connection, $topic));
        }

        dispatch(new SyncGoogleReviewsJob($connection->id));

        return view('web.consent.google-business', ['ok' => true, 'title' => $location['title']]);
    }
}
