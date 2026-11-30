<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ContractorConnection;
use App\Models\User;

class ContractorConnectionPolicy
{
    public function accept(User $user, ContractorConnection $connection): bool
    {
        return $user->id === $connection->connected_user_id
            && $connection->status === ContractorConnection::STATUS_PENDING;
    }
}
