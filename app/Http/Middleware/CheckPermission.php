<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * @param  Next  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            abort(401);
        }

        // A super admin has every permission; a grant or a denial of the person's own wins over their roles (User::hasPermission).
        if (! $user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => "You don't have permission to do this ({$permission})."], 403);
            }

            abort(403, "You don't have permission to do that ({$permission}).");
        }

        return $next($request);
    }
}
