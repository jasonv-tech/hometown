<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Mail\VerifyEmailMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/** A new code to confirm the account's email, sent when the address can take mail; the invitation it unlocks is named in it. */
final readonly class SendEmailCodeAction
{
    public function execute(User $user, ?string $inviteCompany = null): EmailVerificationCode
    {
        $code = EmailVerificationCode::generateForUser($user);
        if ($user->hasDeliverableEmail()) {
            Mail::to($user->email)->send(new VerifyEmailMail($user, $code, $inviteCompany));
        }

        return $code;
    }
}
