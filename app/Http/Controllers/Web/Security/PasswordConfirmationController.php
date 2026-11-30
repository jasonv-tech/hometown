<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Security;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireConfirmedPassword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** POST /portal/account/security/confirm-password: opens the window RequireConfirmedPassword checks. */
final class PasswordConfirmationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user() ?? abort(401);
        if ((string) $user->password === '') {
            return response()->json([
                'code' => 'password_not_set',
                'message' => 'Your account signs in with Google or Apple. Set a password first, then confirm it here.',
                'set_password_url' => route('password.request'),
            ], 409);
        }

        Validator::validate($request->all(), ['password' => ['required', 'string']]);
        if (! Hash::check($request->string('password')->toString(), (string) $user->password)) {
            throw ValidationException::withMessages(['password' => $user->signsInWithProvider()
                ? 'That password is not right. If you signed up with Google or Apple and never set one, set it with the link below.'
                : 'That password is not right.']);
        }

        $request->session()->put(RequireConfirmedPassword::SESSION_KEY, now()->getTimestamp());

        return response()->json([
            'confirmed_until' => now()->addSeconds((int) config('auth.password_timeout'))->toIso8601String(),
        ]);
    }
}
