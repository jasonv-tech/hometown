<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Models\CallDraft;
use App\Models\CallIntakeEvent;

final class ClaimCallDraftAction
{
    /** @return array{claimed: bool, locked_by: ?int, locked_at: ?string} */
    public function execute(CallDraft $draft, int $repUserId, bool $force = false): array
    {

        if ($draft->isLockedByAnotherUser($repUserId) && ! $force) {
            return [
                'claimed' => false,
                'locked_by' => $draft->locked_by_user_id,
                'locked_at' => $draft->locked_at?->toIso8601String(),
            ];
        }

        $draft->setAttribute('locked_by_user_id', $repUserId);
        $draft->locked_at = now();
        $draft->save();

        CallIntakeEvent::record(CallIntakeEvent::TYPE_CLAIM, $repUserId, $draft->id, [
            'forced' => $force,
        ]);

        return [
            'claimed' => true,
            'locked_by' => $draft->locked_by_user_id,
            'locked_at' => $draft->locked_at?->toIso8601String(),
        ];
    }
}
