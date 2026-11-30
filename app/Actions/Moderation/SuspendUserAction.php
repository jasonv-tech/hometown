<?php

declare(strict_types=1);

namespace App\Actions\Moderation;

use App\Actions\Moderation\Concerns\LogsModeration;
use App\Models\Moderation\UserStrike;
use App\Models\Moderation\UserSuspension;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/** Suspend a user. Revokes all Sanctum tokens. Defaults to permanent */
final class SuspendUserAction
{
    use LogsModeration;

    /**
     * Suspend a user. Revokes all Sanctum tokens. Defaults to permanent
     * unless $until is provided.
     */
    public function execute(
        User $user,
        string $reason,
        ?Carbon $until = null,
        ?UserStrike $triggerStrike = null
    ): UserSuspension {
        return DB::transaction(function () use ($user, $reason, $until, $triggerStrike): UserSuspension {
            // Don't stack suspensions, extend the existing active one if any
            $existing = UserSuspension::query()
                ->where('user_id', $user->id)
                ->whereNull('lifted_at')
                ->first();

            if (($existing !== null) && $existing->isActive()) {
                if (($existing->expires_at === null) || ($until instanceof Carbon && $until->gt($existing->expires_at))) {
                    $existing->forceFill([
                        'expires_at' => $until,
                        'reason' => $reason.' (extended)',
                    ])->save();
                }

                return $existing;
            }

            $suspension = UserSuspension::create([
                'user_id' => $user->id,
                'type' => $until instanceof Carbon ? UserSuspension::TYPE_TEMPORARY : UserSuspension::TYPE_PERMANENT,
                'reason' => $reason,
                'triggered_by_strike_id' => $triggerStrike?->id,
                'started_at' => Date::now(),
                'expires_at' => $until,
            ]);

            // Token revocation, forces logout on next API call
            $user->tokens()->delete();

            $this->logActivity($user, $until instanceof Carbon ? 'user.suspended' : 'user.blocked', [
                'suspension_id' => $suspension->id,
                'reason' => $reason,
                'expires_at' => $until?->toIso8601String(),
                'triggered_by_strike_id' => $triggerStrike?->id,
            ]);

            return $suspension;
        });
    }
}
