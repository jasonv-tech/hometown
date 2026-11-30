<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Account\DeleteAccountAction;
use App\Mail\AccountDeletionLinkMail;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The public account deletion page, the address the app stores list for
 * deleting an account without the app: an emailed link, then a confirmation.
 */
class AccountDeletionController extends Controller
{
    /** How long the emailed link and the request behind it stay good. */
    private const int LINK_MINUTES = 60;

    public function show(): Factory|View
    {
        return view('account-deletion');
    }

    /**
     * Emails a confirmation link. The answer is the same whether or not an
     * account uses the address, so the form cannot tell anyone.
     */
    public function requestDeletion(Request $request): RedirectResponse
    {
        $this->normalizeEmailInput($request);
        Validator::validate($request->all(), ['email' => ['required', 'email']]);
        $user = User::where('email', $request->email)->first();

        if ($user !== null) {
            $token = Str::random(60);
            $user->forceFill(['deletion_token' => $token, 'deletion_requested_at' => now()])->save();

            $url = URL::temporarySignedRoute('account.delete.verify', now()->addMinutes(self::LINK_MINUTES), ['token' => $token]);

            Mail::to($user->email)->queue(new AccountDeletionLinkMail($url));
        }

        return back()->with('status', 'If an account uses that email, we sent a link to confirm the deletion. It expires in one hour.');
    }

    public function verify(Request $request, string $token): RedirectResponse|\Illuminate\View\View
    {
        $user = $this->requester(Typed::string($token));

        if (! $user instanceof User || ! $request->hasValidSignature()) {
            return to_route('account.delete')->with('status', 'That link has expired. Ask for a new one below.');
        }

        return view('account-deletion-confirm', ['token' => $token]);
    }

    /**
     * Deletes the account the way the app does: the identity is erased, not only hidden. Everyone confirms by typing
     * DELETE. The emailed link already proved the mailbox is theirs, the same proof a password reset asks for, and a
     * customer a pro added from an invoice never chose a password.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Validator::validate($request->all(), [
            'token' => ['required', 'string'],
            'confirmation' => ['nullable', 'string'],
        ]);

        $user = $this->requester($request->string('token')->toString());
        if (! $user instanceof User) {
            return to_route('account.delete')->with('status', 'That link has expired. Ask for a new one below.');
        }

        if (strtoupper(trim($request->string('confirmation')->toString())) !== 'DELETE') {
            return back()->with('status', 'Type DELETE to confirm.');
        }

        resolve(DeleteAccountAction::class)->execute($user);

        return to_route('account.delete')->with('deleted', true);
    }

    /** The account a deletion token belongs to, while its request is still fresh. */
    private function requester(string $token): ?User
    {
        if ($token === '') {
            return null;
        }

        return User::where('deletion_token', $token)
            ->where('deletion_requested_at', '>=', now()->subMinutes(self::LINK_MINUTES * 2))
            ->first();
    }
}
