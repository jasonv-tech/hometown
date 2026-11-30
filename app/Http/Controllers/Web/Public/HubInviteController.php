<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Public;

use App\Actions\Crm\ConsumeClientInviteAction;
use App\Http\Controllers\Controller;
use App\Http\Support\PendingClientInvite;
use App\Models\ClientInvite;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A pro's invitation to a customer, reached from /invite/{short_code}. Opening it does not use it up. A signed-in
 * customer with a verified email accepts it with "Accept invitation"; a new one signs up from here and the new account
 * accepts it once its email is verified (PendingClientInvite). More in docs/internal/audit/HubInviteController.md.
 */
final class HubInviteController extends Controller
{
    public function __construct(
        private readonly ConsumeClientInviteAction $consumeClientInviteAction,
    ) {}

    public function show(Request $request, string $token): Response|RedirectResponse
    {
        $invite = $this->find($token);
        $user = $request->user();

        if ($user !== null && $invite->consumed_by_user_id === $user->id) {
            return redirect('/portal/client');
        }

        $state = match (true) {
            $invite->isConsumed() => 'accepted',
            $invite->expires_at !== null && $invite->expires_at->isPast() => 'expired',
            default => 'open',
        };
        if ($state === 'open' && $user === null) {
            PendingClientInvite::remember($request, $invite);
        }

        return response(view('web.public.invite', ['invite' => $this->page($invite, $state, $user)]), $state === 'open' ? 200 : 410);
    }

    public function consume(Request $request, string $token): RedirectResponse
    {
        $invite = $this->find($token);
        $user = $this->actor($request);

        if ($invite->consumed_by_user_id === $user->id) {
            return redirect('/portal/client');
        }

        if ($invite->isConsumed() || ($invite->expires_at !== null && $invite->expires_at->isPast())) {
            return redirect('/hub/invite/'.$invite->token);
        }

        abort_if($user->id === $invite->inviter_user_id, 403, 'This is your own invitation. Send the link to your customer.');
        abort_if((bool) $user->is_contractor, 403, 'This invitation is for a customer account. Sign in with the account you use to hire pros.');

        // Accepting ties the account to the record the invitation names
        // (ConsumeClientInviteAction); only a verified email can accept.
        if (! $user->hasVerifiedEmail()) {
            PendingClientInvite::remember($request, $invite, $user);

            return redirect('/verify-email');
        }

        $this->consumeClientInviteAction->execute($invite, $user);

        return redirect('/portal/client');
    }

    private function find(string $token): ClientInvite
    {
        $invite = ClientInvite::with(['inviter', 'company', 'consumedBy'])->where('token', $token)->first();
        abort_if($invite === null, 404, 'Invitation not found.');

        return $invite;
    }

    /**
     * What PublicInvite.tsx reads. It was handed the bare model, so it read
     * "has invited you" with nobody before it; it went unnoticed because the
     * /invite link never reached this page.
     *
     * @return array<string, mixed>
     */
    private function page(ClientInvite $invite, string $state, ?User $user): array
    {
        $company = $invite->company;
        $inviter = $user instanceof User && $user->id === $invite->inviter_user_id;

        return [
            'token' => $invite->token,
            'state' => $state,
            // A contractor account cannot accept (consume() answers 403): it is
            // told so here, instead of pressing Accept and reading "Forbidden".
            'viewer' => match (true) {
                ! $user instanceof User => 'guest',
                $inviter => 'inviter',
                (bool) $user->is_contractor => 'contractor',
                default => 'member',
            },
            'inviter_name' => Typed::filled(trim((string) ($invite->inviter->first_name ?? ''))),
            // Who the pro wrote it for: a stranger holding the link can tell it
            // is not theirs, and the customer can tell it is.
            'first_name' => Typed::filled(trim((string) $invite->first_name)),
            'service_type' => $invite->prefilled_service_type,
            'message' => $invite->prefilled_description,
            'company' => [
                'name' => $company?->name,
                'logo_url' => $company?->logo_url,
                'brand_color' => $company?->brand_color,
                'phone' => $company?->publicPhone(),
                'email' => $company?->business_email,
                'website' => $company?->website,
            ],
            // Only the pro who sent it learns who accepted it.
            'accepted_by' => $inviter && $invite->consumedBy !== null ? trim($invite->consumedBy->first_name.' '.$invite->consumedBy->last_name) : null,
            'accepted_at' => $inviter ? $invite->consumed_at?->toIso8601String() : null,
        ];
    }
}
