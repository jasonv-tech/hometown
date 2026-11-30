<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Oauth\CreateOauthClientAction;
use App\Enums\Platform\BusinessScope;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Oauth\OauthAppInstall;
use App\Models\Oauth\OauthClient;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/** /portal/developer/apps: the developer's OAuth apps, how many pros installed each, and a new one with its secret shown once. */
final class AppsController extends Controller
{
    use ServesTheTenantOwner;

    public function show(): View
    {
        $tenant = $this->tenantOrFail();
        $apps = OauthClient::query()->where('owner_type', $tenant->getMorphClass())->where('owner_id', $tenant->id)->latest()->get();
        $installs = OauthAppInstall::query()->whereIn('oauth_client_id', $apps->pluck('id'))->whereNull('revoked_at')->toBase()->selectRaw('oauth_client_id, COUNT(*) AS n')->groupBy('oauth_client_id')->pluck('n', 'oauth_client_id');

        return $this->page('developer-apps', 'Apps', [
            'apps' => $apps->map(static fn (OauthClient $app): array => [
                'id' => $app->id, 'name' => $app->name, 'redirect_uris' => $app->redirect_uris, 'scopes' => $app->requiredScopes(),
                'optional_scopes' => $app->optionalScopes(), 'installs' => Typed::int($installs[$app->id] ?? 0), 'revoked' => (bool) $app->revoked,
            ])->values()->all(),
            'scopes' => BusinessScope::values(),
        ]);
    }

    public function store(Request $request, CreateOauthClientAction $create): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'name' => ['required', 'string', 'max:80'],
            'redirect_uris' => ['required', 'array', 'min:1', 'max:5'], 'redirect_uris.*' => ['url', 'max:255'],
            'scopes' => ['required', 'array', 'min:1'], 'scopes.*' => [Rule::in(BusinessScope::values())],
            'optional_scopes' => ['sometimes', 'array'], 'optional_scopes.*' => [Rule::in(BusinessScope::values())],
        ]);
        try {
            [$client, $secret] = $create->execute($this->tenantOrFail(), Typed::string($data['name'] ?? null), array_map(Typed::string(...), Typed::list($data['redirect_uris'] ?? null)), array_map(Typed::string(...), Typed::list($data['scopes'] ?? null)), array_map(Typed::string(...), Typed::list($data['optional_scopes'] ?? null)));
        } catch (InvalidArgumentException $invalidArgumentException) {
            return response()->json(['message' => $invalidArgumentException->getMessage(), 'errors' => ['redirect_uris' => [$invalidArgumentException->getMessage()]]], 422);
        }

        return response()->json(['app' => ['id' => $client->id, 'name' => $client->name], 'client_secret' => $secret], 201, ['Cache-Control' => 'no-store']);
    }
}
