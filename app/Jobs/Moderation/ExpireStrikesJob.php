<?php

declare(strict_types=1);

namespace App\Jobs\Moderation;

use App\Actions\Moderation\EvaluateAccountStateAction;
use App\Models\Moderation\UserStrike;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;

/**
 * Daily sweep that re-evaluates account state for users whose strikes crossed the expiry boundary in the last 24h.
 * Strikes are not deleted, the active() scope filters by expires_at, but state may downgrade.
 */
class ExpireStrikesJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $window = Date::now()->subDay();

        $userIds = UserStrike::query()
            ->whereBetween('expires_at', [$window, Date::now()])
            ->whereNull('revoked_at')
            ->pluck('user_id')
            ->unique();

        Log::info('[ExpireStrikesJob] Re-evaluating users with newly-expired strikes', [
            'count' => $userIds->count(),
        ]);

        foreach ($userIds as $userId) {
            $user = User::query()->find(Typed::int($userId));
            if ($user === null) {
                continue;
            }

            resolve(EvaluateAccountStateAction::class)->execute($user);
        }
    }
}
