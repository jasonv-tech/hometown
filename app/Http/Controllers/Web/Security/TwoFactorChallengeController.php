<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Security;

use App\Actions\Auth\DeferLoginToTwoFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** The second step of signing in: a code from the authenticator app or a recovery code. */
final class TwoFactorChallengeController extends Controller
{
    private const int ATTEMPTS = 5;

    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function show(Request $request): View|RedirectResponse
    {
        return $this->pending($request) === null ? to_route('web.login') : view('web.auth.two-factor');
    }

    public function store(Request $request): JsonResponse
    {
        $pending = $this->pending($request);
        if ($pending === null) {
            return response()->json(['message' => 'The sign-in timed out. Enter your email and password again.', 'redirect' => route('web.login')], 419);
        }

        Validator::validate($request->all(), ['code' => ['required', 'string', 'max:32']]);
        // Five wrong codes for one account in 15 minutes, from any address, end the attempt: the
        // password has to be entered again, and the count holds.
        $attempts = 'two-factor:'.$pending['user_id'];
        if (RateLimiter::tooManyAttempts($attempts, self::ATTEMPTS)) {
            $request->session()->forget(DeferLoginToTwoFactor::SESSION_KEY);

            return response()->json(['message' => 'Too many wrong codes. Wait 15 minutes, then sign in again.', 'redirect' => route('web.login')], 429);
        }

        $user = User::query()->find($pending['user_id']);
        if ($user === null || ! $this->twoFactor->verify($user, $request->string('code')->toString())) {
            RateLimiter::hit($attempts, 15 * 60);
            throw ValidationException::withMessages(['code' => 'That code did not work. Use the current code from your app, or one of your recovery codes.']);
        }

        RateLimiter::clear($attempts);

        $request->session()->forget(DeferLoginToTwoFactor::SESSION_KEY);
        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();

        return response()->json(['success' => true, 'redirect' => $pending['redirect']]);
    }

    /** @return array{user_id: int, remember: bool, redirect: string}|null */
    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(DeferLoginToTwoFactor::SESSION_KEY);
        if (! is_array($pending) || ! is_int($pending['user_id'] ?? null) || ! is_int($pending['expires_at'] ?? null) || $pending['expires_at'] < now()->getTimestamp()) {
            return null;
        }

        return ['user_id' => $pending['user_id'], 'remember' => ($pending['remember'] ?? false) === true, 'redirect' => is_string($pending['redirect'] ?? null) ? $pending['redirect'] : '/'];
    }
}
