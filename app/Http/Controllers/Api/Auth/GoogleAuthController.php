<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\OpenSocialAccountAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\GoogleIdentity;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class GoogleAuthController extends Controller
{
    /** Signs in with Google from the app; Google has verified the email, and an account that never confirmed it has now. */
    public function login(Request $request, GoogleIdentity $google): JsonResponse
    {
        Validator::validate($request->all(), [
            'id_token' => ['required', 'string'],
            'is_contractor' => ['sometimes', 'boolean'],
            'business_name' => ['nullable', 'string', 'min:2', 'max:120'],
        ]);

        try {
            $claims = $google->verify($request->string('id_token')->toString());
        } catch (RuntimeException $runtimeException) {
            Log::error('GoogleAuth: '.$runtimeException->getMessage());

            return response()->json(['error' => 'Server misconfiguration'], 500);
        }

        if ($claims === null) {
            return response()->json(['error' => 'Invalid Google token', 'message' => 'We couldn’t verify that Google sign-in. Try again.'], 401);
        }

        $email = strtolower(trim(Typed::string($claims['email'] ?? null)));
        if (! in_array($claims['email_verified'] ?? null, [true, 'true', 1, '1'], true) || $email === '') {
            return response()->json(['error' => 'Email not verified'], 401);
        }

        try {
            $user = User::query()->where('email', $email)->first() ?? resolve(OpenSocialAccountAction::class)->execute(
                $email,
                Typed::filled($claims['given_name'] ?? null),
                Typed::string($claims['family_name'] ?? null),
                Typed::filled($request->input('timezone')),
                $request->boolean('is_contractor'),
                Typed::filled($request->input('business_name')),
            );
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            if ($user->is_active !== true) {
                return response()->json(['error' => 'User inactive'], 403);
            }

            return response()->json(['user' => $user->load('company'), 'token' => $user->createToken('google-token')->plainTextToken, 'token_type' => 'Bearer']);
        } catch (Throwable $throwable) {
            Log::error('GoogleAuth exception', ['msg' => $throwable->getMessage()]);

            return response()->json(['error' => 'Google authentication failed', 'message' => 'We couldn’t sign you in. Try again.'], 500);
        }
    }
}
