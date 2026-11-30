<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A user who holds any permission named in the route (two-factor.role:platform.manage,store.manage) does not
 * get in without an authenticator app; they are sent to set one up and come back.
 */
final class RequireTwoFactorForRole
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        $holds = $user !== null && array_filter($permissions, $user->hasPermission(...)) !== [];
        if (! $holds || ! config('auth.two_factor.enforce') || $user->hasTwoFactor()) {
            return $next($request);
        }

        $inertia = $request->hasHeader('X-Inertia');
        if ($request->expectsJson() && ! $inertia) {
            return response()->json([
                'code' => 'two_factor_required',
                'message' => 'Your role needs two-factor sign-in. Set it up, then try again.',
                'setup_url' => route('account.two-factor'),
            ], 403);
        }

        $request->session()->put('url.intended', $request->fullUrl());

        return $inertia
            ? response('', 409, ['X-Inertia-Location' => route('account.two-factor')])
            : to_route('account.two-factor');
    }
}
