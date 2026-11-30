<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * After the password, a user with an authenticator app is not signed in yet: the session remembers
 * who they are for five minutes and the code at /login/two-factor finishes the sign-in.
 */
final class DeferLoginToTwoFactor
{
    public const string SESSION_KEY = 'login.two_factor';

    public const int SECONDS = 300;

    public function __invoke(Request $request, User $user, bool $remember, string $redirect): JsonResponse|RedirectResponse|null
    {
        if (! $user->hasTwoFactor()) {
            return null;
        }

        Auth::logout();
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, [
            'user_id' => $user->id,
            'remember' => $remember,
            'redirect' => $redirect,
            'expires_at' => now()->addSeconds(self::SECONDS)->getTimestamp(),
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'two_factor' => true, 'redirect' => route('login.two-factor')])
            : to_route('login.two-factor');
    }
}
