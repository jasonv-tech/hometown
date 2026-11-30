<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Network\AcceptConnectionAction;
use App\Actions\Network\InviteByEmailAction;
use App\Actions\Network\InviteContractorAction;
use App\Http\Controllers\Controller;
use App\Mail\ContractorInviteMail;
use App\Models\ContractorConnection;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use Throwable;

final class NetworkController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly InviteContractorAction $inviteAction,
        private readonly AcceptConnectionAction $acceptAction,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $user = $this->actor($request);

        $payload = $this->networkOf($user);

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('web.portal.contractor.network', $payload);
    }

    public function invite(Request $request): JsonResponse
    {
        $validated = ValidInput::of($request->all(), [
            'connected_user_id' => ['required', 'integer', 'exists:users,id', 'different:'.$request->user()?->id],
            'via' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        // Allow inviting any active contractor, verification is for public matching, not for peer-to-peer network
        // connections.
        $targetIsActiveContractor = User::where('id', ($validated['connected_user_id'] ?? null))
            ->where('is_contractor', true)
            ->where('contractor_account_status', User::CONTRACTOR_ACCOUNT_STATUS_ACTIVE)
            ->where('is_active', true)
            ->exists();

        abort_unless($targetIsActiveContractor, 422, 'Target must be an active contractor account.');

        $connection = $this->inviteAction->execute(array_merge(
            $validated,
            ['user_id' => $request->user()?->id],
        ));

        return response()->json(['success' => true, 'connection' => $this->serialize($connection->refresh()->load('contact'))]);
    }

    /**
     * Invite a contractor by email. Works for prospects that aren't on the platform yet, the resulting invite link can
     * be shared or emailed.
     */
    public function inviteByEmail(Request $request): JsonResponse
    {
        $this->normalizeEmailInput($request);
        $validated = ValidInput::of($request->all(), [
            'email' => ['required', 'email:strict', 'max:191'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $result = resolve(InviteByEmailAction::class)->execute([
            'user_id' => (int) $request->user()?->id,
            'email' => ($validated['email'] ?? null),
            'note' => $validated['note'] ?? null,
        ]);

        // Best-effort email delivery. Missing SMTP config shouldn't block the flow, the link is always returned so the
        // contractor can share it.
        $emailSent = false;
        try {
            Mail::to(($validated['email'] ?? null))->send(
                new ContractorInviteMail(
                    $this->actor($request),
                    $result['invite_url'],
                    Typed::stringOrNull($validated['note'] ?? null),
                ),
            );
            $emailSent = true;
        } catch (Throwable $throwable) {
            Log::warning('[invite-email] mail failed', [
                'to' => ($validated['email'] ?? null),
                'error' => $throwable->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'invite_url' => $result['invite_url'],
            'invite_code' => $result['connection']->invite_code,
            'created' => $result['created'],
            'email_sent' => $emailSent,
        ]);
    }

    public function accept(ContractorConnection $connection): JsonResponse
    {
        $this->authorize('accept', $connection);
        $connection = $this->acceptAction->execute($connection);
        $reward = $this->acceptAction->lastXpReward;

        return response()->json(array_merge([
            'success' => true,
            'connection' => $this->serialize($connection->refresh()->load(['contact', 'owner'])),
        ], ($reward ?? []) !== [] ? [
            'xp_awarded' => $reward['xp_awarded'] ?? 0,
            'level_up' => (bool) ($reward['level_up'] ?? false),
            'rank_up' => (bool) ($reward['rank_up'] ?? false),
            'new_tier' => $reward['new_tier'] ?? null,
        ] : []));
    }

    /**
     * The pro's connections, invitations, the directory and the counts.
     *
     * @return array{connections: array<int, array<string, mixed>>, invitesReceived: array<int, array{id: int<0, max>, status: 'accepted'|'blocked'|'pending', from: array{id: int<0, max>, first_name: string|null, last_name: string|null}|null, created_at: string|null}>, directory: array<int, array{id: int<0, max>, first_name: string|null, last_name: string|null, email: string, profile_picture: string|null}>, stats: array{accepted: int<0, max>, pending_sent: int<0, max>, pending_received: int<0, max>}}
     */
    private function networkOf(User $user): array
    {
        [$connections, $invitesReceived] = $this->connectionsOf($user);

        // Network directory = any active contractor account. It deliberately does NOT filter by verification_status here,
        // connections + referrals are part of the "own CRM" surface that all active contractors can use; only PUBLIC
        // matching needs verification.
        $directory = User::where('is_contractor', true)
            ->where('id', '!=', $user->id)
            ->where('contractor_account_status', User::CONTRACTOR_ACCOUNT_STATUS_ACTIVE)
            ->where('is_active', true)
            ->orderBy('first_name')
            ->limit(50)
            ->get(['id', 'first_name', 'last_name', 'email', 'profile_picture'])
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'first_name' => $u->first_name,
                'last_name' => $u->last_name,
                'email' => $u->email,
                'profile_picture' => $u->profile_picture,
            ])
            ->all();

        $stats = [
            'accepted' => ContractorConnection::where('user_id', $user->id)
                ->where('status', ContractorConnection::STATUS_ACCEPTED)->count(),
            'pending_sent' => ContractorConnection::where('user_id', $user->id)
                ->where('status', ContractorConnection::STATUS_PENDING)->count(),
            'pending_received' => count($invitesReceived),
        ];

        return ['connections' => $connections, 'invitesReceived' => $invitesReceived, 'directory' => $directory, 'stats' => $stats];
    }

    /**
     * The pro's connections and the invitations waiting for them.
     *
     * @return array{array<int, array<string, mixed>>, array<int, array{id: int<0, max>, status: 'accepted'|'blocked'|'pending', from: array{id: int<0, max>, first_name: string|null, last_name: string|null}|null, created_at: string|null}>}
     */
    private function connectionsOf(User $user): array
    {
        $connections = ContractorConnection::where('user_id', $user->id)
            ->with('contact:id,first_name,last_name,email,profile_picture')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (ContractorConnection $c): array => $this->serialize($c))
            ->all();

        $invitesReceived = ContractorConnection::where('connected_user_id', $user->id)
            ->where('status', ContractorConnection::STATUS_PENDING)
            ->with('owner:id,first_name,last_name,email,profile_picture')
            ->get()
            ->map(fn (ContractorConnection $c): array => [
                'id' => $c->id,
                'status' => $c->status,
                'from' => $c->owner !== null ? [
                    'id' => $c->owner->id,
                    'first_name' => $c->owner->first_name,
                    'last_name' => $c->owner->last_name,
                ] : null,
                'created_at' => $c->created_at?->toIso8601String(),
            ])
            ->all();

        return [$connections, $invitesReceived];
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(ContractorConnection $c): array
    {
        return [
            'id' => $c->id,
            'status' => $c->status,
            'trust_level' => (int) $c->trust_level,
            'invited_via' => $c->invited_via,
            'note' => $c->note,
            'created_at' => $c->created_at?->toIso8601String(),
            'contact' => $c->contact !== null ? [
                'id' => $c->contact->id,
                'first_name' => $c->contact->first_name,
                'last_name' => $c->contact->last_name,
                'email' => $c->contact->email,
                'profile_picture' => $c->contact->profile_picture,
            ] : null,
        ];
    }
}
