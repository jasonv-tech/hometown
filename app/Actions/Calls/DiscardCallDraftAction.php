<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Models\CallDraft;
use App\Models\CallIntakeEvent;

final class DiscardCallDraftAction
{
    public function execute(CallDraft $draft, int $repUserId, ?string $reason = null): CallDraft
    {

        $draft->update(['status' => CallDraft::STATUS_DISCARDED]);

        CallIntakeEvent::record(CallIntakeEvent::TYPE_DRAFT_DISCARD, $repUserId, $draft->id, [
            'reason' => $reason,
        ]);

        return $draft->refresh();
    }
}
