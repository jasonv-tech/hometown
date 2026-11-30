<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Auth\SendEmailCodeAction;
use App\Actions\Auth\SignInWithGoogleAction;
use App\Actions\Auth\StartAccountAction;
use App\Actions\Network\ConsumeInviteCodeAction;
use App\Http\Controllers\Controller;
use App\Http\Support\PendingClientInvite;
use App\Http\Support\ReturnTo;
use App\Models\ClientInvite;
use App\Models\ContractorConnection;
use App\Models\User;
use App\Services\Platform\PublicOpening;
use App\Support\Timezone;
use App\Support\Typed;
use App\Support\ValidInput;
use Exception;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class WebAuthController extends Controller
{
    /**
     * Show the login page
     */
    public function showLogin(Request $request): Redirector|RedirectResponse|Factory|View
    {
        // Already authenticated: bounce to the right portal, so /login is not a dead end for someone signed in.
        $user = $request->user();
        if ($user instanceof User) {
            return redirect(ReturnTo::homeOf($user));
        }

        // Kept for the Google sign-in, which comes back without it.
        $returnTo = ReturnTo::safe($request->query('return_to'));
        if ($returnTo !== null) {
            $request->session()->put('oauth.return_to', $returnTo);
        }

        return view('web.auth.login');
    }

    /**
     * Show the registration page (gamified)
     */
    public function showRegister(Request $request): Redirector|RedirectResponse|Factory|View
    {
        $user = $request->user();
        if ($user instanceof User) {
            return redirect(ReturnTo::homeOf($user));
        }

        return view('web.auth.register', ['invite' => $this->registrationInvite($request)]);
    }

    /**
     * Signs in for the web session; the React page asks for JSON. A contractor whose application was rejected cannot,
     * as on the API, and the team goes to its dashboard.
     */
    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $this->normalizeEmailInput($request);
        Validator::validate($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            return $this->refused($request, 'The provided credentials do not match our records.', 401);
        }

        $request->session()->regenerate();
        $user = $this->actor($request);
        if ($user->is_contractor === true && $user->contractor_status === User::CONTRACTOR_STATUS_REJECTED) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $this->refused($request, 'Your contractor application was rejected. Please contact support if you think this is a mistake.', 403);
        }

        if ($user->isAdmin()) {
            return $request->expectsJson() ? response()->json(['success' => true, 'redirect' => '/dashboard']) : redirect()->intended('/dashboard');
        }

        // Where they were going (return_to), where the middleware sent them from, or their portal.
        $returnUrl = ReturnTo::safe($request->query('return_to')) ?? ReturnTo::safe($request->session()->pull('url.intended')) ?? ReturnTo::portalOf($user);

        return $request->expectsJson() ? response()->json(['success' => true, 'redirect' => $returnUrl]) : redirect($returnUrl);
    }

    /**
     * Handle registration request (gamified onboarding)
     */
    public function register(Request $request): Redirector|RedirectResponse
    {
        // Phase 9: web register parity with the API. first_name + last_name + business_name are ALL required for
        // contractors, this prevents the legacy "<First>'s Company" placeholder + the rare "null's Company" when
        // first_name was nullable.
        $this->normalizeEmailInput($request);
        $developer = $request->input('account_type') === 'developer';
        $rules = $this->registrationRules($request, $developer);

        $validated = ValidInput::of($request->all(), $rules, [
            'business_name.required' => 'Business name is required for contractors.',
            'business_name.min' => 'Business name must be at least 2 characters.',
        ]);

        // One transaction for the whole account. A contractor needs a user, a company, onboarding progress and a rank
        // to be usable, and the email is unique, so a half-built account is worse than none: the person can never retry
        // with that address. All or nothing.
        $user = DB::transaction(function () use ($request, $validated, $developer): User {
            $phone = Typed::filled($validated['phone'] ?? null);
            $user = User::query()->create([
                'first_name' => $validated['first_name'] ?? null,
                'last_name' => $validated['last_name'] ?? null,
                'email' => Typed::string($validated['email'] ?? null),
                'password' => Hash::make(Typed::string($validated['password'] ?? null)),
                'phone' => $phone,
                'language' => app()->getLocale(),
                'timezone' => Timezone::normalize(Typed::filled($request->input('timezone'))) ?? Timezone::forUser($phone),
                'is_contractor' => $request->boolean('is_contractor'),
                'is_active' => true,
                'joined_at' => Date::now(),
            ]);

            if ($developer) {
                // A developer gets the user alone: no progress, quests, company or invite credit.
                $user->forceFill(['active_profile' => 'developer'])->save();

                return $user;
            }

            $this->creditTheInvite($request, $user);
            resolve(StartAccountAction::class)->execute($user, Typed::string($validated['business_name'] ?? null));

            return $user;
        });

        $this->welcome($request, $user);

        PendingClientInvite::claim($request, $user);

        // Auto-login
        Auth::login($user);

        // Redirect to verify email page first
        return redirect('/verify-email');
    }

    /**
     * Handle logout
     */
    public function logout(Request $request): Redirector|RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Back to the invitation a contractor account was told to log out from.
        return redirect(ReturnTo::safe($request->input('return_to')) ?? '/');
    }

    /**
     * Only the profile is asked for to sign in; the calendar is asked for when the user connects it in settings.
     */
    public function redirectToGoogle(): SymfonyRedirect
    {
        $google = Socialite::driver('google');
        if ($google instanceof AbstractProvider) {
            $google->with(['access_type' => 'offline', 'prompt' => 'consent']);
        }

        return $google->redirect();
    }

    /**
     * Signs in and stays signed in. A new account takes the customer invitation that brought it; one that already
     * existed comes back to the invitation page (oauth.return_to) and accepts it there.
     */
    public function handleGoogleCallback(Request $request, SignInWithGoogleAction $signIn): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
            if (! $google instanceof GoogleUser) {
                throw new RuntimeException('Google answered without an OAuth 2 user.');
            }

            [$user, $isNew] = $signIn->execute($google);
            Auth::login($user, true);
            if ($isNew) {
                PendingClientInvite::claim($request, $user);
            }

            $returnUrl = ReturnTo::safe($request->session()->pull('oauth.return_to')) ?? ReturnTo::portalOf($user);

            return redirect($returnUrl);
        } catch (Exception $exception) {
            Log::error('[GoogleAuth] Login failed', ['error' => $exception->getMessage()]);

            return redirect('/login')->withErrors(['error' => 'We couldn’t sign you in with Google. Try again.']);
        }
    }

    /** The invitation waits for the code, and the code goes out naming the pro who invited them. */
    private function welcome(Request $request, User $user): void
    {
        // A customer invited by a pro accepts once this email is verified (PendingClientInvite). nothing tied the new
        // account to the pro, so their quotes never showed in the portal.
        $invite = PendingClientInvite::find($request, onSignUp: true);
        if ($invite instanceof ClientInvite) {
            PendingClientInvite::remember($request, $invite, $user);
        }

        // The verification email goes outside the transaction on purpose: a mail outage must not roll back a good account,
        // and a new code can always be asked for. It names the pro who invited them.
        try {
            resolve(SendEmailCodeAction::class)->execute($user, $user->is_contractor === true ? null : $invite?->company?->name);
        } catch (Exception $exception) {
            Log::error('Failed to send verification email', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
        }
    }

    /**
     * The invitation that brought the visitor, for the sign-up page: a pro's invitation to a customer, or a
     * contractor's invitation to another contractor. The page picked "contractor" for any invitation, so a customer
     * invited by a pro was asked for their business.
     */
    /** @return array<string, mixed>|null */
    private function registrationInvite(Request $request): ?array
    {
        $invite = PendingClientInvite::find($request, onSignUp: true);
        if ($invite instanceof ClientInvite) {
            // Kept for when the new email is verified, and for Google: an
            // account that already exists comes back to the invitation.
            PendingClientInvite::remember($request, $invite);
            $request->session()->put('oauth.return_to', '/hub/invite/'.$invite->token);

            return [
                'kind' => 'client',
                'code' => $invite->token,
                'email' => $invite->email,
                'first_name' => $invite->first_name,
                'company_name' => $invite->company?->name,
                'brand_color' => $invite->company?->brand_color,
            ];
        }

        $code = $request->query('invite') ?? session('invite.code');
        if (! is_string($code) || strlen($code) === 64) {
            return null;
        }

        // Only a real invitation greets anyone, and the name kept in the session only for its own code.
        $code = strtoupper(trim($code));
        if (! ContractorConnection::where('invite_code', $code)->exists()) {
            return null;
        }

        $kept = session('invite.code') === $code;

        return [
            'kind' => 'contractor',
            'code' => $code,
            'email' => $kept ? session('invite.email') : null,
            'inviter_name' => $kept ? session('invite.inviter_name') : null,
        ];
    }

    /**
     * The rules of the account being opened: a contractor needs a business name, a developer is never one.
     *
     * @return array<string, string>
     */
    private function registrationRules(Request $request, bool $developer): array
    {
        $baseRules = [
            'email' => 'required|string|email:strict|max:50|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'required|string|max:50',
            'is_contractor' => 'boolean',
            // An Estimate API account (developer portal), only while self-signup is open.
            'account_type' => resolve(PublicOpening::class)->selfSignup() ? 'nullable|in:client,contractor,developer' : 'nullable|in:client,contractor',
        ];

        $contractorRules = [
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'business_name' => 'required|string|min:2|max:120',
        ];

        $clientRules = [
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
        ];

        if ($developer) {
            $request->merge(['is_contractor' => false]);
        }

        return $request->boolean('is_contractor', false)
            ? array_merge($baseRules, $contractorRules)
            : array_merge($baseRules, $clientRules);
    }

    /**
     * A sign-up that carries a contractor's invite code claims the pending connection and credits the inviter. A bad
     * code never blocks the sign-up.
     */
    private function creditTheInvite(Request $request, User $user): void
    {
        $code = Typed::filled($request->input('invite')) ?? Typed::filled($request->query('invite'));
        if ($code === null) {
            return;
        }

        try {
            resolve(ConsumeInviteCodeAction::class)->execute($code, $user);
        } catch (Throwable $throwable) {
            Log::warning('[invite] consume failed', ['code' => $code, 'error' => $throwable->getMessage()]);
        }
    }

    private function refused(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['success' => false, 'message' => $message], $status)
            : back()->withErrors(['email' => $message])->onlyInput('email');
    }
}
