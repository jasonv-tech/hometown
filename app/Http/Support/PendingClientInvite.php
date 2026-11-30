<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Actions\Crm\ConsumeClientInviteAction;
use App\Models\ClientInvite;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A pro's invitation that brought a visitor, kept in the session from the invitation page until the visitor has an
 * account with a verified email. Accepting ties the account to the record the invitation names
 * (ConsumeClientInviteAction), and only a verified email accepts. More in docs/internal/audit/PendingClientInvite.md.
 */
final class PendingClientInvite
{
    public const string SESSION_KEY = 'client_invite';

    public static function remember(Request $request, ClientInvite $invite, ?User $user = null): void
    {
        $request->session()->put(self::SESSION_KEY, $invite->token);

        if ($user instanceof User && $user->is_contractor !== true && ! $user->hasVerifiedEmail()) {
            $invite->update(['pending_user_id' => $user->id]);
        }
    }

    /**
     * The invitation in the session, or on the sign-up page and form, while it
     * is still open. Any other request that named one in its query was shown
     * as waiting on it.
     */
    public static function find(Request $request, bool $onSignUp = false): ?ClientInvite
    {
        $token = ($onSignUp ? $request->input('invite') : null) ?? $request->session()->get(self::SESSION_KEY);
        if (! is_string($token) || strlen($token) !== 64) {
            return null;
        }

        $invite = ClientInvite::with('company')->where('token', $token)->first();

        return $invite !== null && ! $invite->isConsumed() && ! $invite->expires_at?->isPast() ? $invite : null;
    }

    /** The invitation this account is waiting to accept, from this session or kept for it. */
    public static function forAccount(Request $request, User $user): ?ClientInvite
    {
        return self::find($request) ?? self::keptFor($user);
    }

    /** The invitation kept for this account until its email is verified. */
    public static function keptFor(User $user): ?ClientInvite
    {
        return ClientInvite::with('company')
            ->where('pending_user_id', $user->id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }

    /**
     * Accepts the pending invitation for a customer whose email is verified,
     * and returns it. A contractor account never accepts one; an unverified
     * one keeps it for when the email is verified.
     */
    public static function claim(Request $request, User $user): ?ClientInvite
    {
        if ($user->is_contractor === true) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        if (! $user->hasVerifiedEmail()) {
            return null;
        }

        $invite = self::forAccount($request, $user);
        $request->session()->forget(self::SESSION_KEY);
        if (! $invite instanceof ClientInvite) {
            return null;
        }

        try {
            return resolve(ConsumeClientInviteAction::class)->execute($invite, $user);
        } catch (Throwable $throwable) {
            // The account stays; the customer can open the invitation again and accept it.
            Log::warning('[invite] client invite not accepted', ['invite_id' => $invite->id, 'error' => $throwable->getMessage()]);

            return null;
        }
    }
}
