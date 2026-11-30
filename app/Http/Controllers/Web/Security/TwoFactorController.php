<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Security;

use App\Http\Controllers\Controller;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Turning an authenticator app on and off from the account's security settings. */
final class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function show(Request $request): JsonResponse
    {
        $row = $request->user()?->twoFactor;

        return response()->json([
            'enabled' => $row?->confirmed_at !== null,
            'confirmed_at' => $row?->confirmed_at?->toIso8601String(),
            'recovery_codes_left' => $row?->confirmed_at !== null ? count($row->recovery_codes_hashed) : null,
            'required' => $this->required($request),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user() ?? abort(401);
        // A new secret would switch the app off until it is confirmed again.
        if ($user->hasTwoFactor()) {
            throw ValidationException::withMessages(['two_factor' => 'Two-factor sign-in is already on. Turn it off before you set up another app.']);
        }

        return response()->json($this->twoFactor->begin($user), 201, ['Cache-Control' => 'no-store']);
    }

    public function confirm(Request $request): JsonResponse
    {
        Validator::validate($request->all(), ['code' => ['required', 'string', 'size:6']]);
        $codes = $this->twoFactor->confirm($request->user() ?? abort(401), $request->string('code')->toString());
        if ($codes === null) {
            throw ValidationException::withMessages(['code' => 'That code did not match. Check the time on your phone and use the newest code.']);
        }

        return response()->json(['recovery_codes' => $codes], 200, ['Cache-Control' => 'no-store']);
    }

    public function recoveryCodes(Request $request): JsonResponse
    {
        $user = $request->user() ?? abort(401);
        if (! $user->hasTwoFactor()) {
            abort(404);
        }

        return response()->json(['recovery_codes' => $this->twoFactor->regenerateRecoveryCodes($user)], 200, ['Cache-Control' => 'no-store']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user() ?? abort(401);
        if ($this->required($request)) {
            throw ValidationException::withMessages(['two_factor' => 'Your role needs two-factor sign-in. Set up a new app before you remove this one.']);
        }

        $this->twoFactor->disable($user);

        return response()->json(['enabled' => false]);
    }

    /** The role the panel's two-factor.role middleware names, while it is enforced. */
    private function required(Request $request): bool
    {
        return (bool) config('auth.two_factor.enforce') && (bool) $request->user()?->hasPermission('platform.manage');
    }
}
