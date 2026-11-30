<?php

declare(strict_types=1);

namespace App\Actions\Moderation\Concerns;

use App\Enums\ActivityActorType;
use App\Models\ActivityEntry;
use App\Models\User;
use Illuminate\Support\Facades\Date;

/** Writes a moderation step to the account's activity, as the admin who took it or as the system. */
trait LogsModeration
{
    /**
     * @param  array<string, mixed>  $payload
     */
    private function logActivity(User $user, string $kind, array $payload): void
    {
        ActivityEntry::create([
            'company_id' => $user->company?->id,
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->id,
            'actor_user_id' => $payload['admin_id'] ?? null,
            // An admin is a user; which one is actor_user_id. 'admin' is not
            // an ActivityActorType, and revoking a strike, lifting a
            // suspension or blocking anyone threw on it and rolled back.
            'actor_type' => isset($payload['admin_id']) ? ActivityActorType::User->value : ActivityActorType::System->value,
            'kind' => $kind,
            'summary' => $kind,
            'payload' => $payload,
            'occurred_at' => Date::now(),
        ]);
    }
}
