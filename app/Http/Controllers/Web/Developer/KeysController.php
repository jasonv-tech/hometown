<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Credits\GrantFreeLiveCreditsAction;
use App\Actions\Platform\PauseApiKeyAction;
use App\Actions\Platform\ResumeApiKeyAction;
use App\Actions\Platform\RotateApiKeyAction;
use App\Actions\Platform\SetAutoPauseAction;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\CreditLot;
use App\Models\User;
use App\Services\Platform\ApiKeyService;
use App\Services\Platform\PublicOpening;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * The account's keys, test and live: made, rotated, revoked, paused, resumed, their address lists changed, and
 * whether they pause on unusual traffic. Every change asks for the password; a secret is shown once and never again.
 */
final class KeysController extends Controller
{
    use ServesTheTenantOwner;

    public function __construct(private readonly ApiKeyService $keys, private readonly PublicOpening $opening, private readonly GrantFreeLiveCreditsAction $free) {}

    public function show(): View
    {
        $tenant = $this->tenantOrFail();

        return $this->page('developer-keys', 'Keys', [
            'tenant' => ['id' => $tenant->public_id, 'name' => $tenant->name, 'status' => $tenant->status->value],
            'keys' => $tenant->keys()->orderByDesc('id')->get()->map(fn (ApiKey $k): array => $this->row($k))->values()->all(),
            'requireAllowlist' => $this->opening->requiresAllowlist(),
            'liveBlocked' => $tenant->liveKeyBlocker($this->owner()),
            'autoPause' => $this->autoPauseOf($tenant),
        ]);
    }

    /** Whether the keys of an environment also pause, not only warn, when their traffic looks unusual. */
    public function autoPause(Request $request, SetAutoPauseAction $set): JsonResponse
    {
        Validator::validate($request->all(), ['environment' => ['required', 'in:live,test'], 'on' => ['required', 'boolean']]);
        $tenant = $this->tenantOrFail();
        $set->execute($tenant, ApiKeyEnvironment::from($request->string('environment')->toString()), $request->boolean('on'), (int) $this->actorId());

        return response()->json(['auto_pause' => $this->autoPauseOf($tenant)]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        Validator::validate($request->all(), [
            'name' => ['required', 'string', 'max:80'],
            'environment' => ['required', 'in:live,test'],
            'cidrs' => ['nullable', 'array', 'max:10'],
            'cidrs.*' => ['string', 'max:43'],
        ]);
        $env = ApiKeyEnvironment::from($request->string('environment')->toString());
        $cidrs = $this->cidrs($request->input('cidrs'), $env);
        $blocked = $env === ApiKeyEnvironment::Live ? $tenant->liveKeyBlocker($this->owner()) : null;
        if ($blocked !== null) {
            throw ValidationException::withMessages(['environment' => $blocked]);
        }

        [$key, $secret] = $this->keys->issue($tenant, $env, $request->string('name')->toString(), $tenant->grantableScopes(), $cidrs === [] ? null : $cidrs, $this->actorId(), ip: $request->ip());
        if ($env === ApiKeyEnvironment::Live) {
            // The month's free credits come with the first live key, and a failure there never costs the
            // key its secret; the hourly run grants what is missing.
            rescue(fn (): ?CreditLot => $this->free->execute($tenant));
        }

        return response()->json(['key' => $this->row($key), 'secret' => $secret], 201, ['Cache-Control' => 'no-store']);
    }

    /** A new address list, or none; the secret stays the same. */
    public function update(Request $request, string $key): JsonResponse
    {
        $mine = $this->mine($key);
        Validator::validate($request->all(), ['cidrs' => ['present', 'nullable', 'array', 'max:10'], 'cidrs.*' => ['string', 'max:43']]);
        $cidrs = $this->cidrs($request->input('cidrs'), $mine->environment);
        $mine->forceFill(['allowed_cidrs' => $cidrs === [] ? null : $cidrs])->save();
        $this->keys->record($mine, 'cidrs_changed', $this->actorId(), $request->ip(), ['cidrs' => $cidrs]);

        return response()->json(['key' => $this->row($mine->refresh())]);
    }

    public function rotate(Request $request, string $key, RotateApiKeyAction $rotate): JsonResponse
    {
        $old = $this->mine($key);
        [$new, $secret] = $rotate($old, $this->actorId(), $request->ip());

        return response()->json(['key' => $this->row($new), 'old' => $this->row($old->refresh()), 'secret' => $secret], 201, ['Cache-Control' => 'no-store']);
    }

    public function revoke(Request $request, string $key): JsonResponse
    {
        $old = $this->mine($key);
        $this->keys->revoke($old, $this->actorId(), $request->ip());

        return response()->json(['key' => $this->row($old->refresh())]);
    }

    public function pause(string $key, PauseApiKeyAction $pause): JsonResponse
    {
        $mine = $this->mine($key);
        $pause($mine, 'owner', actorId: $this->actorId(), notify: false);

        return response()->json(['key' => $this->row($mine->refresh())]);
    }

    public function resume(Request $request, string $key, ResumeApiKeyAction $resume): JsonResponse
    {
        $paused = $this->mine($key);
        $resume($paused, (int) $this->actorId(), $request->ip());

        return response()->json(['key' => $this->row($paused->refresh())]);
    }

    /** @return array{test: bool, live: bool} */
    private function autoPauseOf(ApiTenant $tenant): array
    {
        return ['test' => $tenant->auto_pause_on_anomaly_test === true, 'live' => $tenant->auto_pause_on_anomaly_live === true];
    }

    /** @return array<string, mixed> */
    private function row(ApiKey $k): array
    {
        return [
            'id' => $k->public_id, 'name' => $k->name, 'environment' => $k->environment->value, 'prefix' => $k->prefix,
            'cidrs' => $k->allowed_cidrs ?? [], 'last_used_at' => $k->last_used_at?->toIso8601String(),
            'expires_at' => $k->expires_at?->toIso8601String(), 'revoked_at' => $k->revoked_at?->toIso8601String(),
            'paused_at' => $k->paused_at?->toIso8601String(), 'created_at' => $k->created_at?->toIso8601String(),
        ];
    }

    private function mine(string $publicId): ApiKey
    {
        return $this->tenantOrFail()->keys()->where('public_id', $publicId)->first() ?? abort(404);
    }

    private function owner(): User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : abort(403);
    }

    /** @return list<string> */
    private function cidrs(mixed $given, ApiKeyEnvironment $env): array
    {
        $cidrs = array_values(array_filter(is_array($given) ? $given : [], is_string(...)));
        foreach ($cidrs as $i => $cidr) {
            if (! $this->isAddress($cidr)) {
                throw ValidationException::withMessages(["cidrs.{$i}" => __('developer.cidr_invalid')]);
            }
        }

        if ($env === ApiKeyEnvironment::Live && $this->opening->requiresAllowlist() && $cidrs === []) {
            throw ValidationException::withMessages(['cidrs' => __('developer.cidr_needed')]);
        }

        return $cidrs;
    }

    /** Whether the text is an IP address or a range of them, like 203.0.113.0/24. */
    private function isAddress(string $value): bool
    {
        $range = preg_match('#^[0-9a-fA-F:.]+/\d{1,3}$#', $value) === 1 && IpUtils::checkIp(explode('/', $value)[0], $value);

        return $range || filter_var($value, FILTER_VALIDATE_IP) !== false;
    }
}
