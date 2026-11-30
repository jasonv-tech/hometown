<?php

declare(strict_types=1);

namespace App\Http\Controllers\Oauth;

use App\Models\Oauth\OauthClient;
use Illuminate\Http\Request;
use Laravel\Passport\Http\Controllers\ConvertsPsrResponses;
use Laravel\Passport\Http\Controllers\HandlesOAuthErrors;
use Laravel\Passport\Http\Controllers\RetrievesAuthRequestFromSession;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * POST /oauth/authorize: the pro approves the app. The token carries the scopes the app needs and only the
 * optional ones the pro left checked.
 */
final readonly class ApproveConsentController
{
    use ConvertsPsrResponses;
    use HandlesOAuthErrors;
    use RetrievesAuthRequestFromSession;

    public function __construct(private AuthorizationServer $server) {}

    public function __invoke(Request $request, ResponseInterface $psrResponse): Response
    {
        $authRequest = $this->getAuthRequestFromSession($request);
        $client = OauthClient::query()->find($authRequest->getClient()->getIdentifier());
        $checked = array_values(array_filter((array) $request->input('optional_scopes', []), is_string(...)));
        $kept = array_values(array_filter(
            $authRequest->getScopes(),
            static fn (ScopeEntityInterface $scope): bool => ! in_array($scope->getIdentifier(), $client?->optionalScopes() ?? [], true) || in_array($scope->getIdentifier(), $checked, true),
        ));
        $authRequest->setScopes($kept);
        $authRequest->setAuthorizationApproved(true);

        return $this->withErrorHandling(fn (): Response => $this->convertResponse($this->server->completeAuthorizationRequest($authRequest, $psrResponse)));
    }
}
