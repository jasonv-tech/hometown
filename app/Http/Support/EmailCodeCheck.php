<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * A code typed to verify an email, on the web and in the app. Each emailed code takes five wrong tries
 * (EmailVerificationCode::matching) and each account ten a day, so the six digits cannot be walked through.
 */
final class EmailCodeCheck
{
    public const int WRONG_PER_DAY = 10;

    /**
     * @return array{code: ?EmailVerificationCode, error: ?string, status: int}
     */
    public static function for(User $user, string $code): array
    {
        $key = 'email-code-wrong:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::WRONG_PER_DAY)) {
            return ['code' => null, 'error' => 'Too many wrong codes today. Use the button in the newest email, or try again tomorrow.', 'status' => 429];
        }

        $match = EmailVerificationCode::matching($user, $code);
        if ($match instanceof EmailVerificationCode) {
            return ['code' => $match, 'error' => null, 'status' => 200];
        }

        RateLimiter::hit($key, 86400);
        $error = EmailVerificationCode::where('user_id', $user->id)->exists()
            ? "That code isn't right. Use the code in the newest email."
            : 'This code no longer works. Ask for a new one.';

        // 422, which API clients show as written; the app shows a 400 as
        // "Connection problem".
        return ['code' => null, 'error' => $error, 'status' => 422];
    }
}
