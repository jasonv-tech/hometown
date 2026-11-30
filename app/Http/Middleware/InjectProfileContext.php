<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SetupProgressService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Gives every view the signed-in account's profile context and setup checklist. */
class InjectProfileContext
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User) {
            // Share profile context with all views
            view()->share('profileContext', $user->getProfileContext());

            // Share setup-progress so the sidebar checklist renders on every
            // portal page, not just the dashboard. Computed on each request
            // so it always reflects real state (no stale flags).
            try {
                view()->share('setupProgress', resolve(SetupProgressService::class)->for($user));
            } catch (Throwable) {
                // Never block a request because the checklist failed to compute.
                view()->share('setupProgress');
            }
        }

        return $next($request);
    }
}
