<?php

declare(strict_types=1);

namespace App\Actions\Network;

use App\Actions\Gamification\AwardXpAction;
use App\Enums\XpSource;
use App\Models\ContractorConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AcceptConnectionAction
{
    /** @var array<string, mixed>|null */
    public ?array $lastXpReward = null;

    public function __construct(
        private readonly AwardXpAction $awardXp,
    ) {}

    public function execute(ContractorConnection $connection): ContractorConnection
    {
        $fresh = DB::transaction(function () use ($connection): ContractorConnection {
            $connection->update([
                'status' => ContractorConnection::STATUS_ACCEPTED,
                'trust_level' => max((int) $connection->trust_level, 1),
            ]);

            ContractorConnection::updateOrCreate(
                [
                    'user_id' => $connection->connected_user_id,
                    'connected_user_id' => $connection->user_id,
                ],
                [
                    'status' => ContractorConnection::STATUS_ACCEPTED,
                    'trust_level' => max((int) $connection->trust_level, 1),
                    'invited_via' => $connection->invited_via,
                ],
            );

            return $connection->refresh();
        });

        // Both sides earn a small bonus (source_id keeps it idempotent).
        if (($inviter = User::find($fresh->user_id)) !== null) {
            $this->awardXp->execute($inviter, XpSource::ConnectionAccepted, null, [
                'source_id' => "connection:{$fresh->id}:accept",
            ]);
        }

        if (($invitee = User::find($fresh->connected_user_id)) !== null) {
            // Surface the invitee's XP, they are the acting user in the controller that triggered the accept, so the
            // toast renders on their screen.
            $this->lastXpReward = $this->awardXp->execute(
                $invitee,
                XpSource::ConnectionAccepted,
                null,
                ['source_id' => "connection:{$fresh->id}:accept:invitee"],
            );
        }

        return $fresh;
    }
}
