<?php

declare(strict_types=1);

namespace App\Actions\Moderation;

use App\Actions\Moderation\Concerns\LogsModeration;
use App\Models\Moderation\ModerationEvent;
use App\Models\Moderation\UserStrike;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/** Issue a strike from a moderation outcome. Runs strike escalation */
final readonly class IssueStrikeAction
{
    use LogsModeration;

    public function __construct(
        private EvaluateAccountStateAction $evaluateAccountStateAction,
    ) {}

    /**
     * Issue a strike from a moderation outcome. Runs strike escalation
     * evaluation in the same transaction.
     */
    public function execute(
        User $user,
        ?ModerationEvent $event,
        string $severity = UserStrike::SEVERITY_MAJOR,
        ?string $reasonCode = null,
        ?string $reason = null,
        ?User $issuedBy = null
    ): UserStrike {
        $points = (int) (config("moderation.strikes.severity_points.{$severity}", 2));
        $expiryDays = (int) config('moderation.strikes.expiry_days', 180);

        return DB::transaction(function () use ($user, $event, $severity, $reasonCode, $reason, $issuedBy, $points, $expiryDays): UserStrike {
            $strike = UserStrike::create([
                'user_id' => $user->id,
                'severity' => $severity,
                'points' => $points,
                'reason_code' => $reasonCode ?? ($event?->flags[0] ?? 'policy_violation'),
                'reason' => $reason,
                'moderation_event_id' => $event?->id,
                'content_type' => $event?->content_type,
                'content_id' => $event?->content_id,
                'issued_by' => $issuedBy?->id,
                'expires_at' => Date::now()->addDays($expiryDays),
            ]);

            $this->logActivity($user, 'strike.issued', [
                'strike_id' => $strike->id,
                'severity' => $severity,
                'points' => $points,
                'reason_code' => $strike->reason_code,
                'moderation_event_id' => $event?->id,
            ]);

            $this->evaluateAccountStateAction->execute($user->refresh());

            return $strike;
        });
    }
}
