<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Moderation\UserSuspension;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks write requests from suspended/blocked users with a 403 JSON
 * payload that the frontend uses to drive the SuspensionBanner +
 * /moderation/suspended router guard.
 */
class EnsureNotSuspended
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (($user === null)) {
            return $next($request);
        }

        $suspension = UserSuspension::query()
            ->where('user_id', $user->id)
            ->active()
            ->latest('id')
            ->first();

        if (($suspension === null)) {
            return $next($request);
        }

        $es = str_starts_with((string) ($user->language ?? 'en'), 'es');

        return response()->json([
            'error' => 'account_suspended',
            'message' => $suspension->isPermanent()
                ? ($es ? 'Tu cuenta ha sido bloqueada permanentemente.' : 'Your account has been permanently blocked.')
                : ($es ? 'Tu cuenta está suspendida temporalmente.' : 'Your account is temporarily suspended.'),
            'suspension' => [
                'id' => $suspension->id,
                'type' => $suspension->type,
                'reason' => $suspension->reason,
                'started_at' => $suspension->started_at?->toIso8601String(),
                'expires_at' => $suspension->expires_at?->toIso8601String(),
                'appeal_status' => $suspension->appeal_status,
                'is_permanent' => $suspension->isPermanent(),
            ],
        ], 403);
    }
}
