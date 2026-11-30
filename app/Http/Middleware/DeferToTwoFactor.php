<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\Auth\DeferLoginToTwoFactor;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On the sign-in routes: when the password (or Google) signed in someone with an authenticator app,
 * the sign-in is held back and finished by the code at /login/two-factor, which then goes where the
 * sign-in was going.
 */
final class DeferToTwoFactor
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // Only a sign-in this request made: someone already signed in is left as they were.
        $signedInBefore = $request->user() !== null;
        $response = $next($request);
        $user = $request->user();
        if ($signedInBefore || ! $user instanceof User || ! $user->hasTwoFactor() || $response->getStatusCode() >= 400) {
            return $response;
        }

        // The Google callback keeps the sign-in remembered; the form says it in its own field.
        $remember = $request->routeIs('auth.google.callback') || $request->boolean('remember');

        return resolve(DeferLoginToTwoFactor::class)($request, $user, $remember, $this->target($response)) ?? $response;
    }

    /** Where the finished sign-in goes: the page the answer was about to send the user to. */
    private function target(Response $response): string
    {
        if ($response instanceof RedirectResponse) {
            return $response->getTargetUrl();
        }

        $data = $response instanceof JsonResponse ? $response->getData(true) : null;
        $redirect = is_array($data) ? ($data['redirect'] ?? null) : null;

        return is_string($redirect) ? $redirect : '/';
    }
}
