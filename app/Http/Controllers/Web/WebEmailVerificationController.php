<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Auth\SendEmailCodeAction;
use App\Http\Controllers\Controller;
use App\Http\Support\EmailCodeCheck;
use App\Http\Support\PendingClientInvite;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Support\Typed;
use Closure;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class WebEmailVerificationController extends Controller
{
    /**
     * Show verify email page
     */
    public function showVerifyPage(Request $request): RedirectResponse|\Illuminate\View\View
    {
        $user = $this->actor($request);

        if ($user->hasVerifiedEmail()) {
            return redirect('/portal/client')->with('message', 'Email already verified');
        }

        return view('web.verify-email', [
            'user' => $user,
            'email' => $user->email,
            // What the code is for, when a pro's invitation is waiting on it.
            'inviteCompany' => ($waiting = PendingClientInvite::forAccount($request, $user)?->company)?->name,
            'inviteBrandColor' => $waiting?->brand_color,
        ]);
    }

    /**
     * The link in a verification email. It runs in a transaction with the code's row locked, so two clicks at once
     * cannot both verify; each outcome (log-in, success, already-verified, expired, invalid) has its own page text.
     */
    public function verifyWithToken(Request $request, string $token): Factory|View
    {
        $logIn = $this->logInFirst($request, $token);
        if ($logIn instanceof View) {
            return $logIn;
        }

        $result = $this->spend($token);

        // No sign-in from the link: the session is already this account's.
        $connectedTo = $result['state'] === 'success' && ($result['user'] !== null)
            ? PendingClientInvite::claim($request, $result['user'])?->company?->name
            : null;

        return view('web.verify-email-result', [
            'state' => $result['state'],
            'user' => $result['user'],
            'signedIn' => $result['user'] !== null && $request->user()?->id === $result['user']->id,
            'connectedTo' => $connectedTo,
            'returnTo' => null,
        ]);
    }

    /**
     * Resend verification email (web form submission or AJAX)
     */
    public function resendVerificationEmail(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $refused = $this->signedOutOrVerified($request, $user, static fn (): RedirectResponse => back()->with('message', 'Email already verified'))
            ?? $this->tooSoon($request, $user);
        if ($refused !== null || ! $user instanceof User) {
            return $refused ?? redirect('/login');
        }

        RateLimiter::hit('verify-email:'.$user->id, 3600);

        resolve(SendEmailCodeAction::class)->execute($user, PendingClientInvite::forAccount($request, $user)?->company?->name);

        // The verify-email-result page reads the `resend_ok` / `resend_err` flashes for its inline banner.
        return $this->answer($request, ['message' => 'Verification email sent', 'email' => $user->email], 200,
            static fn (): RedirectResponse => back()->with('resend_ok', true)->with('message', 'Verification email sent!'));
    }

    /**
     * Verify with code (web form submission or AJAX)
     */
    public function verifyWithCode(Request $request): JsonResponse|RedirectResponse
    {
        Validator::validate($request->all(), [
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        $refused = $this->signedOutOrVerified($request, $user, static fn (): RedirectResponse => redirect('/portal/client')->with('message', 'Email already verified'));
        if ($refused !== null || ! $user instanceof User) {
            return $refused ?? redirect('/login');
        }

        $check = EmailCodeCheck::for($user, Typed::string($request->input('code')));
        $verificationCode = $check['code'];
        if ($verificationCode === null) {
            return $this->answer($request, ['error' => $check['error']], $check['status'], static fn (): RedirectResponse => back()->with('error', $check['error']));
        }

        if ($verificationCode->isExpired()) {
            $verificationCode->delete();

            return $this->answer($request, ['error' => 'This code expired. Ask for a new one.'], 422, static fn (): RedirectResponse => back()->with('error', 'This code expired. Ask for a new one.'));
        }

        $user->markEmailAsVerified();
        $verificationCode->delete();
        $connectedTo = PendingClientInvite::claim($request, $user)?->company?->name;

        // The pro the account was just added to, for the page to say so.
        return $this->answer($request, ['message' => 'Email verified.', 'email_verified' => true, 'user' => $user->fresh(), 'connected_to' => $connectedTo], 200,
            static fn (): RedirectResponse => redirect($user->is_contractor === true ? '/portal/contractor' : '/portal/client')->with('message', 'Email verified.'));
    }

    /**
     * Only the account's own session verifies it: a click from any browser verified a stranger's account and handed
     * them the owner's records. Mail scanners that open links do not verify it either.
     */
    private function logInFirst(Request $request, string $token): ?View
    {
        $code = EmailVerificationCode::where('token', $token)->first(['user_id', 'expires_at']);
        $owner = $code?->user;
        if ($code === null || ! $owner instanceof User || $code->isExpired() || $request->user()?->id === $code->user_id || $owner->hasVerifiedEmail()) {
            return null;
        }

        // The sign-in page fills in the email; the session carries it, so it stays out of the URL and the logs.
        if ($request->user() === null) {
            $request->session()->flash('login_email', $owner->email);
        }

        return view('web.verify-email-result', [
            'state' => 'log-in',
            'user' => null,
            'signedIn' => ($request->user() !== null),
            // The pro waiting on this account, so the page says who.
            'connectedTo' => PendingClientInvite::keptFor($owner)?->company?->name,
            'returnTo' => '/email/verify/'.$token,
        ]);
    }

    /** @return array{state: string, user: ?User} */
    private function spend(string $token): array
    {
        return DB::transaction(function () use ($token): array {
            $verificationCode = EmailVerificationCode::where('token', $token)->lockForUpdate()->first();
            if ($verificationCode === null) {
                return ['state' => 'invalid', 'user' => null];
            }

            $user = $verificationCode->user;
            $verificationCode->delete();

            $state = match (true) {
                $verificationCode->isExpired() => 'expired',
                $user === null => 'invalid',
                $user->hasVerifiedEmail() => 'already-verified',
                default => 'success',
            };
            if ($state === 'success') {
                $user?->markEmailAsVerified();
            }

            return ['state' => $state, 'user' => $user];
        });
    }

    /** @param  Closure(): RedirectResponse  $verified  the page for an account already verified */
    private function signedOutOrVerified(Request $request, ?User $user, Closure $verified): JsonResponse|RedirectResponse|null
    {
        return match (true) {
            ! $user instanceof User => $this->answer($request, ['error' => 'Unauthenticated'], 401, static fn (): RedirectResponse => redirect('/login')),
            $user->hasVerifiedEmail() => $this->answer($request, ['message' => 'Email already verified', 'email_verified' => true], 200, $verified),
            default => null,
        };
    }

    /** Five codes an hour, and a minute between two. */
    private function tooSoon(Request $request, ?User $user): JsonResponse|RedirectResponse|null
    {
        if (! $user instanceof User) {
            return null;
        }

        if (RateLimiter::tooManyAttempts('verify-email:'.$user->id, 5)) {
            return $this->answer($request, ['error' => 'You asked for several new codes. Try again in an hour.'], 429,
                static fn (): RedirectResponse => back()->with('resend_err', 'You asked for several new codes. Try again in an hour.'));
        }

        $last = EmailVerificationCode::where('user_id', $user->id)->orderBy('created_at', 'desc')->first();
        $waitSeconds = $last === null ? 0 : 60 - (int) $last->created_at->diffInSeconds(now());
        if ($waitSeconds <= 0) {
            return null;
        }

        return $this->answer($request, ['error' => 'Wait a minute before asking for a new code.', 'retry_after' => $waitSeconds], 429,
            static fn (): RedirectResponse => back()->with('resend_err', "Wait {$waitSeconds} seconds before asking for a new link."));
    }

    /**
     * The same answer as JSON for the app and scripts, or as the page a browser goes to.
     *
     * @param  array<string, mixed>  $json
     * @param  Closure(): RedirectResponse  $page
     */
    private function answer(Request $request, array $json, int $status, Closure $page): JsonResponse|RedirectResponse
    {
        return $request->wantsJson() || $request->ajax() ? response()->json($json, $status) : $page();
    }
}
