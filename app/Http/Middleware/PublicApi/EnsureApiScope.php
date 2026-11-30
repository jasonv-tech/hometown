<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi;

use App\Data\Platform\BusinessSubject;
use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiCaller;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** A route that needs a scope the key was not given answers 403 scope_missing. */
final class EnsureApiScope
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        // A Business API call carries its subject; an Estimate API call its key.
        $subject = ApiCaller::subjectOrNull();
        $allowed = $subject instanceof BusinessSubject ? $subject->allows($scope) : ApiCaller::key()->allows($scope);
        if (! $allowed && $subject instanceof BusinessSubject && $subject->credential === 'oauth') {
            // The app asks for more than the pro granted: the pro must approve it again.
            throw Problem::make('scope_missing', "The pro has not granted the {$scope} scope to this app. Send them to reconsent_url.", 'scope', extra: [
                'reconsent_url' => rtrim(config()->string('app.url'), '/').'/oauth/authorize?'.http_build_query(['client_id' => $subject->oauthClientId, 'response_type' => 'code', 'scope' => $scope]),
            ]);
        }

        if (! $allowed) {
            throw Problem::make('scope_missing', "This credential needs the {$scope} scope.", 'scope');
        }

        // What each app's calls use, so a review can see a scope asked for and never used.
        if ($subject instanceof BusinessSubject && $subject->oauthClientId !== null) {
            DB::table('oauth_scope_usage')->upsert([['oauth_client_id' => $subject->oauthClientId, 'scope' => $scope, 'day' => now()->toDateString(), 'requests' => 1]], ['oauth_client_id', 'scope', 'day'], ['requests' => DB::raw('requests + 1')]);
        }

        return $next($request);
    }
}
