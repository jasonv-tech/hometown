<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A portal that belongs to one of the two profiles: anyone else is sent to the other portal with the reason. */
abstract class EnsuresTheActiveProfile
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return to_route('web.login');
        }

        $refusal = $this->refusal($user);
        if ($refusal !== null) {
            return to_route($this->otherPortal())->with('error', $refusal);
        }

        return $next($request);
    }

    /** Why this account may not open the page, or null when it may. */
    abstract protected function refusal(User $user): ?string;

    abstract protected function otherPortal(): string;
}
