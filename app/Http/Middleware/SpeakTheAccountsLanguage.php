<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** The developer portal answers in the language its pages are read in: Spanish for an account that reads in Spanish. */
final class SpeakTheAccountsLanguage
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && is_string($user->language) && str_starts_with(strtolower($user->language), 'es')) {
            App::setLocale('es');
        }

        return $next($request);
    }
}
