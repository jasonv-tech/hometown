<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Auth\SendEmailCodeAction;
use App\Http\Support\EmailCodeCheck;
use App\Models\EmailVerificationCode;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class EmailVerificationController extends Controller
{
    /**
     * Send or resend verification email
     */
    public function sendVerificationEmail(Request $request): JsonResponse
    {
        $user = $this->actor($request);

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email already verified',
                'email_verified' => true,
            ]);
        }

        // Rate limiting: 1 email per 60 seconds, max 5 per hour
        $rateLimitKey = 'verify-email:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return response()->json([
                'error' => 'You asked for several new codes. Try again in an hour.',
                'retry_after' => $seconds,
            ], 429);
        }

        // Check if last code was sent less than 60 seconds ago
        $lastCode = EmailVerificationCode::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if (($lastCode !== null) && $lastCode->created_at->diffInSeconds(now()) < 60) {
            $waitSeconds = 60 - $lastCode->created_at->diffInSeconds(now());

            return response()->json([
                'error' => 'Wait a minute before asking for a new code.',
                'retry_after' => $waitSeconds,
            ], 429);
        }

        // 1 hour window
        RateLimiter::hit($rateLimitKey, 3600);

        resolve(SendEmailCodeAction::class)->execute($user);

        return response()->json([
            'message' => 'Verification email sent',
            'email' => $user->email,
        ]);
    }

    /**
     * Verify email with 6-digit code
     */
    public function verifyWithCode(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $this->actor($request);

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email already verified',
                'email_verified' => true,
            ]);
        }

        $check = EmailCodeCheck::for($user, Typed::string($request->code));
        $verificationCode = $check['code'];

        if (($verificationCode === null)) {
            return response()->json(['error' => $check['error']], $check['status']);
        }

        if ($verificationCode->isExpired()) {
            $verificationCode->delete();

            return response()->json([
                'error' => 'This code expired. Ask for a new one.',
            ], 422);
        }

        // Mark email as verified
        $user->markEmailAsVerified();

        // Delete the used code
        $verificationCode->delete();

        return response()->json([
            'message' => 'Email verified.',
            'email_verified' => true,
            'user' => $user->fresh(),
        ]);
    }
}
