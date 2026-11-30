<?php

declare(strict_types=1);

namespace App\Actions\Network;

use App\Actions\Gamification\AwardXpAction;
use App\Enums\XpSource;
use App\Models\ContractorConnection;
use App\Models\User;

/**
 * Called right after a new user registers with an ?invite=CODE in the URL. If the code matches a pending invite, the
 * connection is claimed (status = accepted, invitee_user_id stamped) and the inviter is credited with the
 * "FriendSignup" XP rule via AwardXpAction (idempotent on connection.id).
 */
final readonly class ConsumeInviteCodeAction
{
    public function __construct(
        private AwardXpAction $awardXp,
    ) {}

    public function execute(string $code, User $newUser): ?ContractorConnection
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }

        $connection = ContractorConnection::where('invite_code', $code)
            ->whereIn('status', [ContractorConnection::STATUS_PENDING, ContractorConnection::STATUS_ACCEPTED])
            ->first();
        if (($connection === null)) {
            return null;
        }

        // Defensive: don't let someone claim their own invite.
        if ((int) $connection->user_id === (int) $newUser->id) {
            return null;
        }

        $connection->fill([
            'connected_user_id' => $newUser->id,
            'invitee_user_id' => $newUser->id,
            'status' => ContractorConnection::STATUS_ACCEPTED,
        ])->save();

        if ($connection->signup_credited_at === null) {
            $inviter = User::find($connection->user_id);
            if ($inviter !== null) {
                $this->awardXp->execute(
                    $inviter,
                    XpSource::FriendSignup,
                    null,
                    [
                        'source_id' => 'connection:'.$connection->id,
                        'description' => 'Friend signed up via your invite',
                    ],
                );
                $connection->forceFill(['signup_credited_at' => now()])->save();
            }
        }

        return $connection;
    }
}
