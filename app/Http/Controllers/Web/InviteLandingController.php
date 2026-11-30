<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Network\ConsumeInviteCodeAction;
use App\Http\Controllers\Controller;
use App\Http\Support\PendingClientInvite;
use App\Models\ClientInvite;
use App\Models\ContractorConnection;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Public landing for a `/invite/{code}` link. If the code matches a pending invite, it is stashed in session + bounce to
 * /register with the invite email pre-filled. Invalid codes fall through to /register without the prefill. More in
 * docs/internal/audit/InviteLandingController.md.
 */
final class InviteLandingController extends Controller
{
    public function show(Request $request, string $code): RedirectResponse
    {
        $code = strtoupper(trim($code));
        $connection = ContractorConnection::where('invite_code', $code)->first();

        // Authed user? consume + bounce into their portal.
        if ($request->user() !== null && $connection !== null) {
            try {
                resolve(ConsumeInviteCodeAction::class)->execute($code, $this->actor($request));
            } catch (Throwable $e) {
                Log::warning('[invite-landing] consume failed', ['code' => $code, 'error' => $e->getMessage()]);
            }

            return redirect('/portal/contractor/network');
        }

        if (($connection === null)) {
            $clientInvite = ClientInvite::where('short_code', $code)->first();
            if ($clientInvite !== null) {
                return to_route('hub.invite.detail', $clientInvite->token);
            }

            // A link that matches nothing says so, and no invitation kept from an
            // earlier link, a pro's or a customer's, greets the next person on this browser.
            session()->forget(['invite.code', 'invite.email', 'invite.inviter_name', PendingClientInvite::SESSION_KEY, 'oauth.return_to']);

            return redirect('/register?invite_invalid=1');
        }

        session([
            'invite.code' => $code,
            'invite.email' => $connection->invite_email,
            'invite.inviter_name' => User::find($connection->user_id)?->first_name,
        ]);

        return redirect('/register?invite='.$code);
    }
}
