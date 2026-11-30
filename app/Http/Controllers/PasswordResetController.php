<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Auth\SignOutEverywhereAction;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

class PasswordResetController extends Controller
{
    private const string LINK_GONE = 'This link expired or was already used. Ask for a new one below.';

    /** Show the "forgot password" web form */
    public function showForgotForm(): Factory|View
    {
        return view('auth.passwords.forgot');
    }

    /** Send reset link, handles both web form (redirect) and API (JSON) */
    public function sendResetLink(Request $request): JsonResponse|RedirectResponse
    {
        $this->normalizeEmailInput($request);
        Validator::validate($request->all(), ['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        // The same answer whether or not an account uses the email, so the form tells nobody which accounts exist.
        $minutes = (int) config('auth.passwords.users.expire', 60);
        $sent = "If an account uses that email, a link to set a new password is on its way. It works for {$minutes} minutes.";

        return $request->expectsJson()
            ? response()->json(['message' => $sent])
            : back()->with('status', $sent)->withInput();
    }

    /**
     * The page the link in the email opens. A link that expired or was used
     * says so before anything is typed; an email with no account reads the
     * same, so the page tells nobody which emails have one.
     */
    public function showResetForm(Request $request, string $token): Factory|View
    {
        $email = strtolower(trim($request->string('email', '')->toString()));
        $user = $email === '' ? null : User::where('email', $email)->first();
        $valid = $user !== null && Password::broker()->tokenExists($user, Typed::string($token));

        return view('auth.passwords.reset', ['token' => $token, 'email' => $email, 'valid' => $valid]);
    }

    /** Process the reset form submission */
    public function handleReset(Request $request): RedirectResponse|\Illuminate\View\View
    {
        $this->normalizeEmailInput($request);
        Validator::validate($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'token' => ['required'],
        ], [
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => "The two passwords don't match.",
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill(['password' => Hash::make($password)])->save();
                resolve(SignOutEverywhereAction::class)->execute($user);
                // The reset link reached this inbox, and whoever opened it set
                // the password: the email is theirs.
                if (! $user->hasVerifiedEmail()) {
                    $user->markEmailAsVerified();
                }
            }
        );

        // One message for a bad link and an unknown email, so the reset names no account.
        return $status === Password::PASSWORD_RESET
            ? view('auth.passwords.success')
            : back()->withErrors(['email' => [self::LINK_GONE]]);
    }
}
