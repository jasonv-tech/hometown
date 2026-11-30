<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * @param  Next  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Not logged in → bounce to login while remembering where the user came from.
        if (($user === null)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized. Admin access required.'], 401);
            }

            return redirect()->guest(route('admin.login'));
        }

        // Logged in as a non-admin: drop the session and ask them to re-auth as admin.
        if (! $user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized. Admin access required.'], 403);
            }

            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('admin.login')->with('warning',
                'That page requires an admin account. Please sign in with admin credentials.');
        }

        return $next($request);
    }
}
