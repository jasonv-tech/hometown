<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Oauth\UninstallAppAction;
use App\Actions\Platform\OpenBusinessAccountAction;
use App\Actions\Platform\RotateApiKeyAction;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Enums\Platform\BusinessScope;
use App\Http\Controllers\Controller;
use App\Http\Resources\Portal\PortalUserResource;
use App\Models\Company;
use App\Models\Oauth\OauthAppInstall;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiTenant;
use App\Models\User;
use App\Services\Platform\ApiKeyService;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * /portal/contractor/developer: the pro's Business API keys, each limited to the modules it needs, shown once
 * when made, with a week of calls, and the apps the pro connected, each one a click from losing its access.
 */
final class BusinessKeysController extends Controller
{
    public function __construct(private readonly ApiKeyService $keys, private readonly OpenBusinessAccountAction $account) {}

    public function show(Request $request): View
    {
        $tenant = $this->tenant($request);
        $calls = ApiRequest::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('occurred_at', '>=', now()->subDays(7))->count();
        $user = $request->user();

        return view('web.portal.page', [
            'page' => 'contractor-developer', 'portal' => 'contractor', 'title' => 'Developer',
            'user' => $user instanceof User ? PortalUserResource::of($user) : null,
            'props' => [
                'keys' => ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->latest('id')->get()->map($this->row(...))->values()->all(),
                'scopes' => BusinessScope::values(),
                'calls7d' => $calls,
                'apps' => $this->apps($request),
                'apiHost' => config('platform.host'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'name' => ['required', 'string', 'max:80'],
            'scopes' => ['required', 'array', 'min:1'], 'scopes.*' => [Rule::in(BusinessScope::values())],
        ]);
        [$key, $secret] = $this->keys->issue($this->tenant($request), ApiKeyEnvironment::Live, Typed::string($data['name'] ?? null), array_values(array_unique(array_map(Typed::string(...), Typed::list($data['scopes'] ?? null)))), null, $request->user()?->id, ip: $request->ip());

        return response()->json(['key' => $this->row($key), 'secret' => $secret], 201, ['Cache-Control' => 'no-store']);
    }

    public function rotate(Request $request, string $key, RotateApiKeyAction $rotate): JsonResponse
    {
        [$new, $secret] = $rotate($this->mine($request, $key), $request->user()?->id, $request->ip());

        return response()->json(['key' => $this->row($new), 'secret' => $secret], 201, ['Cache-Control' => 'no-store']);
    }

    public function revoke(Request $request, string $key): JsonResponse
    {
        $mine = $this->mine($request, $key);
        $this->keys->revoke($mine, $request->user()?->id, $request->ip());

        return response()->json(['key' => $this->row($mine->refresh())]);
    }

    public function disconnect(Request $request, int $install, UninstallAppAction $uninstall): JsonResponse
    {
        $uninstall->execute(OauthAppInstall::query()->whereKey($install)->where('user_id', $request->user()?->id)->whereNull('revoked_at')->firstOrFail());

        return response()->json(['apps' => $this->apps($request)]);
    }

    /** @return list<array{id: int, name: string, scopes: list<string>, connected_at: string}> */
    private function apps(Request $request): array
    {
        return array_values(OauthAppInstall::query()->with('client')->where('user_id', $request->user()?->id)->whereNull('revoked_at')->latest('installed_at')->get()
            ->map(static fn (OauthAppInstall $app): array => ['id' => $app->id, 'name' => Typed::string($app->client?->name), 'scopes' => $app->granted_scopes, 'connected_at' => $app->installed_at->toIso8601String()])->all());
    }

    private function tenant(Request $request): ApiTenant
    {
        $user = $request->user();
        $company = $user instanceof User ? $user->company : null;
        abort_unless($user instanceof User && $company instanceof Company, 403);

        return $this->account->execute($user, $company);
    }

    private function mine(Request $request, string $publicId): ApiKey
    {
        return ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $this->tenant($request)->id)->where('public_id', $publicId)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function row(ApiKey $key): array
    {
        return [
            'id' => $key->public_id, 'name' => $key->name, 'prefix' => $key->prefix, 'scopes' => (array) $key->scopes,
            'last_used_at' => $key->last_used_at?->toIso8601String(), 'revoked_at' => $key->revoked_at?->toIso8601String(),
            'created_at' => $key->created_at?->toIso8601String(),
        ];
    }
}
