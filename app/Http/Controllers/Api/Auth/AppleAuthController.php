<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\OpenSocialAccountAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AppleIdentity;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class AppleAuthController extends Controller
{
    /**
     * Signs in with Apple from the app. Shipped builds send `id_token` and flat name fields, read as aliases. Apple's
     * `sub` is the stable key: it sends the email only on the first authorization, so a returning user is found by
     * sub, a first sign-in by an email that already has an account links to it, and a new user needs the email.
     */
    public function login(Request $request, AppleIdentity $apple): JsonResponse
    {
        $this->readTheOldFields($request);
        Validator::validate($request->all(), [
            'identity_token' => ['required', 'string'],
            'user_data' => ['nullable', 'array'],
            'user_data.email' => ['nullable', 'email'],
            'user_data.firstName' => ['nullable', 'string'],
            'user_data.lastName' => ['nullable', 'string'],
            'is_contractor' => ['sometimes', 'boolean'],
            'business_name' => ['nullable', 'string', 'min:2', 'max:120'],
        ]);

        try {
            $claims = $apple->verify($request->string('identity_token')->toString());
            $appleSub = Typed::string($claims['sub'] ?? null);
            if ($claims === null || $appleSub === '') {
                Log::warning('AppleAuth: the identity token did not verify');

                return response()->json(['error' => 'Invalid Apple token', 'message' => 'We couldn’t verify your Apple sign-in. Try again.'], 401);
            }

            $email = strtolower(trim(Typed::filled($claims['email'] ?? null) ?? Typed::string($request->input('user_data.email'))));
            $user = $this->accountFor($appleSub, $email) ?? $this->openAccount($request, $appleSub, $email);
            if (! $user instanceof User) {
                Log::warning('AppleAuth: new user with no email available');

                return response()->json(['error' => 'Email not provided', 'message' => 'Apple did not share your email. In Settings → Apple ID → Sign in with Apple, remove this app and try again, or use another sign-in method.'], 400);
            }

            if ($user->is_active !== true) {
                Log::warning('AppleAuth: User inactive', ['user_id' => $user->id]);

                return response()->json(['error' => 'User inactive', 'message' => 'Your account is inactive. Please contact support.'], 403);
            }

            Log::info('AppleAuth: Login successful', ['user_id' => $user->id]);

            return response()->json(['user' => $user->load('company'), 'token' => $user->createToken('apple-token')->plainTextToken, 'token_type' => 'Bearer']);
        } catch (Throwable $throwable) {
            Log::error('AppleAuth exception', ['msg' => $throwable->getMessage(), 'trace' => $throwable->getTraceAsString()]);

            return response()->json(['error' => 'Apple authentication failed', 'message' => 'We couldn’t sign you in. Try again.'], 500);
        }
    }

    /** id_token and flat first_name, last_name and email, from builds shipped before user_data. */
    private function readTheOldFields(Request $request): void
    {
        if (! $request->filled('identity_token') && $request->filled('id_token')) {
            $request->merge(['identity_token' => $request->input('id_token')]);
        }

        if (! $request->has('user_data') && ($request->filled('first_name') || $request->filled('last_name') || $request->filled('email'))) {
            $request->merge(['user_data' => array_filter([
                'firstName' => Typed::filled($request->input('first_name')),
                'lastName' => Typed::filled($request->input('last_name')),
                'email' => Typed::filled($request->input('email')),
            ], static fn (?string $value): bool => $value !== null)]);
        }
    }

    /** The account that signed in with Apple before, or the one that already has the email, which takes the sub. */
    private function accountFor(string $appleSub, string $email): ?User
    {
        $user = User::query()->where('apple_sub', $appleSub)->first() ?? $this->byEmail($appleSub, $email);
        // Apple proved the email: an account that never confirmed it has now.
        if ($user instanceof User && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $user;
    }

    private function byEmail(string $appleSub, string $email): ?User
    {
        $user = $email !== '' ? User::query()->where('email', $email)->first() : null;
        if ($user instanceof User) {
            $user->forceFill(['apple_sub' => $appleSub])->save();
            Log::info('AppleAuth: linked sub to existing email account', ['user_id' => $user->id]);
        }

        return $user;
    }

    /** A new account for an email Apple shared; none without one. */
    private function openAccount(Request $request, string $appleSub, string $email): ?User
    {
        if ($email === '') {
            return null;
        }

        $user = resolve(OpenSocialAccountAction::class)->execute(
            $email,
            Typed::filled($request->input('user_data.firstName')),
            Typed::string($request->input('user_data.lastName')),
            Typed::filled($request->input('timezone')),
            $request->boolean('is_contractor'),
            Typed::filled($request->input('business_name')),
        );
        // The sub is how Apple finds this account next time; it sends the email only once.
        $user->forceFill(['apple_sub' => $appleSub])->save();

        return $user;
    }
}
