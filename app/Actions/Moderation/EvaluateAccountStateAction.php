<?php

declare(strict_types=1);

namespace App\Actions\Moderation;

use App\Models\Moderation\UserStrike;
use App\Models\Moderation\UserSuspension;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\Date;

/** Compute current account state from active strikes and apply */
final readonly class EvaluateAccountStateAction
{
    public function __construct(
        private SuspendUserAction $suspendUserAction,
        private BlockUserAction $blockUserAction,
    ) {}

    /**
     * Compute current account state from active strikes and apply
     * suspension/block actions if escalation thresholds are crossed.
     *
     * @return array{points: int, action: string}
     */
    public function execute(User $user): array
    {
        $strikes = UserStrike::query()->where('user_id', $user->id)->active()->get();
        $points = Typed::int($strikes->sum('points'));
        $hasSevere = $strikes->contains(fn (UserStrike $s): bool => $s->severity === UserStrike::SEVERITY_SEVERE);

        $tempThreshold = (int) config('moderation.strikes.temp_suspension_threshold', 3);
        $permThreshold = (int) config('moderation.strikes.permanent_block_threshold', 6);

        $hadPriorSuspension = UserSuspension::query()
            ->where('user_id', $user->id)
            ->exists();

        $alreadyActive = UserSuspension::query()
            ->where('user_id', $user->id)
            ->whereNull('lifted_at')
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', Date::now());
            })
            ->exists();

        $action = 'active';

        if ($alreadyActive) {
            return ['points' => $points, 'action' => 'unchanged'];
        }

        if ($points >= $permThreshold || ($hasSevere && $hadPriorSuspension)) {
            $latest = $strikes->sortByDesc('id')->first();
            $this->blockUserAction->execute($user, 'auto_block_strike_threshold', $latest);
            $action = 'permanent_block';
        } elseif ($points >= $tempThreshold) {
            $days = $hadPriorSuspension
                ? (int) config('moderation.strikes.temp_suspension_escalated_days', 30)
                : (int) config('moderation.strikes.temp_suspension_initial_days', 7);

            $latest = $strikes->sortByDesc('id')->first();
            $this->suspendUserAction->execute($user, 'auto_suspend_strike_threshold', Date::now()->addDays($days), $latest);
            $action = 'temporary_suspension';
        }

        return ['points' => $points, 'action' => $action];
    }
}
