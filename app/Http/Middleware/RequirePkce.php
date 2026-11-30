<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Oauth\OauthClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** An authorization request is the code flow with an S256 code challenge, or it is refused before any consent. */
final class RequirePkce
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $client = OauthClient::query()->find($request->string('client_id', '')->toString());
        $wantsPkce = ! $client instanceof OauthClient || $client->pkce_required;
        $s256 = $request->query('code_challenge_method') === 'S256' && strlen($request->string('code_challenge', '')->toString()) >= 43;
        if ($request->query('response_type') !== 'code' || ($wantsPkce && ! $s256)) {
            return response()->json(['error' => 'invalid_request', 'error_description' => 'Use the authorization code flow with an S256 code_challenge.'], 400);
        }

        return $next($request);
    }
}
