<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Auth\SignOutEverywhereAction;
use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

/**
 * The app's password reset: a six-digit code by email, then a new password. More in
 * docs/internal/audit/PasswordCodeController.md.
 */
class PasswordCodeController extends Controller
{
    private const array VERIFY_CODE_RULES = [
        'email' => ['required', 'email'],
        'code' => ['required', 'string'],
        'password' => ['required', 'string', 'min:8'],
        'password_confirmation' => ['sometimes', 'required', 'same:password'],
    ];

    private const int MINUTES = 15;

    private const int WRONG_CODES_ALLOWED = 5;

    private const int CODES_PER_HOUR = 5;

    private const int WRONG_PER_DAY = 10;

    public function sendCode(Request $request): JsonResponse
    {
        $this->normalizeEmailInput($request);
        Validator::validate($request->all(), ['email' => ['required', 'email']]);

        $sent = 'If an account uses that email, a code is on its way. It works for '.self::MINUTES.' minutes.';
        $user = User::where('email', $request->email)->first();
        $key = 'password-code-send:'.$request->string('email');
        // No new code while the day's wrong codes are used up: it could not be
        // used, and the answer stays the same either way.
        if (($user === null) || RateLimiter::tooManyAttempts($key, self::CODES_PER_HOUR)
            || RateLimiter::tooManyAttempts('password-code-wrong:'.$request->string('email'), self::WRONG_PER_DAY)) {
            return response()->json(['message' => $sent]);
        }

        RateLimiter::hit($key, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('password_reset_codes')->updateOrInsert(
            ['email' => $user->email],
            ['code' => $code, 'failed_attempts' => 0, 'created_at' => now()]
        );

        // Queued, so an answer for an address with an account takes as long as
        // one without: waiting on the mail server showed which was which.
        Mail::to($user->email)->queue(new PasswordResetCodeMail($code, self::MINUTES));

        return response()->json(['message' => $sent]);
    }

    public function verifyCode(Request $request): JsonResponse
    {
        $this->normalizeEmailInput($request);
        Validator::validate($request->all(), self::VERIFY_CODE_RULES);

        // 422, which the app shows as written: it shows any 400 as "Connection
        // problem", and with five tries a code the customer could not tell was
        // wrong was a dead end.
        $gone = response()->json(['error' => 'This code no longer works. Check the email address above, then tap Send code for a new one.'], 422);
        $wrongToday = 'password-code-wrong:'.$request->string('email');
        if (RateLimiter::tooManyAttempts($wrongToday, self::WRONG_PER_DAY)) {
            return response()->json(['error' => 'Too many wrong codes today. Try again tomorrow, or reset your password from the sign-in page on the website.'], 422);
        }

        $record = DB::table('password_reset_codes')->where('email', $request->email)->first();
        if ($record === null || Date::parse(Typed::string($record->created_at))->addMinutes(self::MINUTES)->isPast()) {
            return $gone;
        }

        // A try takes one of the code's turns before the code is compared, in
        // one statement, so a burst of tries at once gets no more than five.
        $codes = DB::table('password_reset_codes')->where('email', $request->email);
        if ((clone $codes)->where('failed_attempts', '<', self::WRONG_CODES_ALLOWED)->increment('failed_attempts') === 0) {
            (clone $codes)->delete();

            return $gone;
        }

        if (! hash_equals(Typed::string($record->code), Typed::string($request->code))) {
            return $this->wrongCode($wrongToday, $codes, $gone);
        }

        // The code is used once: of two resets with it at the same moment,
        // only the one that deletes it goes on.
        $user = User::where('email', $request->email)->first();
        if (($user === null) || (clone $codes)->where('code', $record->code)->delete() !== 1) {
            return $gone;
        }

        $user->forceFill(['password' => Hash::make(Typed::string($request->password))])->save();
        // As on the web: whoever has the inbox has the account, and nothing
        // made with the old password stays signed in.
        resolve(SignOutEverywhereAction::class)->execute($user);
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return response()->json(['message' => 'Password updated. Sign in with your new password.']);
    }

    /** A wrong code counts against the day, and the last allowed try ends the code. */
    private function wrongCode(string $wrongToday, Builder $codes, JsonResponse $gone): JsonResponse
    {
        RateLimiter::hit($wrongToday, 86400);
        if (Typed::int((clone $codes)->value('failed_attempts')) >= self::WRONG_CODES_ALLOWED) {
            (clone $codes)->delete();

            return $gone;
        }

        return response()->json(['error' => "That code isn't right. Use the code in the newest email."], 422);
    }
}
