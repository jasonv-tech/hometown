<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\Gamification\AdvanceQuestsAction;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Moves the signed-in user's quests forward on each portal page. */
class CheckUserQuests
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User) {
            resolve(AdvanceQuestsAction::class)->execute($user);
        }

        return $next($request);
    }
}
