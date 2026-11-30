<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Crm\CreateClientInviteAction;
use App\Http\Controllers\Controller;
use App\Models\ClientInvite;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class InvitesController extends Controller
{
    public function index(Request $request): JsonResponse|RedirectResponse|View
    {
        $user = $request->user();
        $company = $user?->companies()->first();

        if (($company === null)) {
            return redirect('/portal/contractor');
        }

        $allInvites = ClientInvite::where('company_id', $company->id)
            ->with('expectedCustomer:id,first_name,last_name')
            ->orderByDesc('created_at')
            ->get();

        $invites = $allInvites->map(fn (ClientInvite $i): array => [
            'id' => $i->id,
            'token' => $i->token,
            'short_code' => $i->short_code,
            'invite_url' => $i->invite_url,
            'email' => $i->email,
            'first_name' => $i->first_name,
            // The customer record this link is tied to, found from the email or
            // phone the pro typed. Shown so the pro catches a typo that matched
            // someone else.
            'customer_name' => $i->expectedCustomer?->full_name,
            'channel_sent' => $i->channel_sent?->value,
            'status' => $this->resolveStatus($i),
            'expires_at' => $i->expires_at?->toIso8601String(),
            'consumed_at' => $i->consumed_at?->toIso8601String(),
            'created_at' => $i->created_at?->toIso8601String(),
        ])->all();

        $stats = [
            'total' => $allInvites->count(),
            'pending' => $allInvites->filter(fn (ClientInvite $i): bool => ! $i->isConsumed() && ! $i->isExpired())->count(),
            'accepted' => $allInvites->filter(fn (ClientInvite $i): bool => $i->isConsumed())->count(),
            'expired' => $allInvites->filter(fn (ClientInvite $i): bool => $i->isExpired())->count(),
        ];

        $payload = [
            'invites' => $invites,
            'stats' => $stats,
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('web.portal.contractor.invites', $payload);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $company = $this->proCompany($request);

        $this->normalizeEmailInput($request);
        $data = ValidInput::of($request->all(), [
            'email' => ['nullable', 'email:strict', 'max:255'],
            'phone_e164' => ['nullable', 'string', 'max:20'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'prefilled_service_type' => ['nullable', 'string', 'max:100'],
            'prefilled_description' => ['nullable', 'string', 'max:1000'],
            'channel_sent' => ['required', 'string', 'in:email,sms,link'],
        ]);

        $invite = resolve(CreateClientInviteAction::class)->execute([
            ...$data,
            'company_id' => $company->id,
            'inviter_user_id' => $user->id,
        ]);

        return response()->json([
            'id' => $invite->id,
            'token' => $invite->token,
            'short_code' => $invite->short_code,
            'invite_url' => $invite->invite_url,
            'customer_name' => $invite->expectedCustomer?->full_name,
            'status' => 'pending',
        ], 201);
    }

    private function resolveStatus(ClientInvite $invite): string
    {
        if ($invite->isConsumed()) {
            return 'accepted';
        }

        if ($invite->isExpired()) {
            return 'expired';
        }

        return 'pending';
    }
}
