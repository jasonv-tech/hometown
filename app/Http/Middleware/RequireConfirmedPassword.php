<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The dashboard's sensitive writes ask for the password again when it was last confirmed more than
 * auth.password_timeout seconds ago. The answer is a 423 the page turns into the password dialog,
 * never a redirect, so the form the user filled in stays where it was.
 */
final class RequireConfirmedPassword
{
    public const string SESSION_KEY = 'auth.password_confirmed_at';

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (self::confirmedRecently($request)) {
            return $next($request);
        }

        $user = $request->user();

        return response()->json([
            'code' => 'password_confirmation_required',
            'message' => 'Confirm your password to continue.',
            'confirm_url' => route('portal.security.confirm-password'),
            // An account made with Google or Apple may never have set the password it is asked for.
            'set_password_url' => $user !== null && ((string) $user->password === '' || $user->signsInWithProvider()) ? route('password.request') : null,
        ], 423);
    }

    public static function confirmedRecently(Request $request): bool
    {
        $at = $request->session()->get(self::SESSION_KEY);
        $at = is_int($at) ? $at : 0;

        return $at > 0 && now()->getTimestamp() - $at < (int) config('auth.password_timeout');
    }
}
