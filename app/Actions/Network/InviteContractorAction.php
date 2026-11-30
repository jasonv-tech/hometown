<?php

declare(strict_types=1);

namespace App\Actions\Network;

use App\Models\ContractorConnection;
use App\Support\Typed;

final class InviteContractorAction
{
    /** @param  array<string, mixed>  $payload */
    public function execute(array $payload): ContractorConnection
    {

        return ContractorConnection::updateOrCreate(
            [
                'user_id' => Typed::int($payload['user_id'] ?? null),
                'connected_user_id' => Typed::int($payload['connected_user_id'] ?? null),
            ],
            [
                'status' => ContractorConnection::STATUS_PENDING,
                'invited_via' => $payload['via'] ?? null,
                'note' => $payload['note'] ?? null,
            ],
        );
    }
}
