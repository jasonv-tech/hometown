<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Actions\Contractors\Concerns\DecidesAProfileChange;
use App\Models\ContractorProfileChangeRequest;
use App\Models\User;

final class RejectProfileChangeAction
{
    use DecidesAProfileChange;

    public function execute(ContractorProfileChangeRequest $request, User $admin, string $reason): void
    {
        $this->guardDecision($request, $admin);

        $reason = trim($reason);
        if ($reason === '') {
            abort(422, 'A rejection reason is required so the contractor knows what to fix.');
        }

        $request->forceFill([
            'status' => ContractorProfileChangeRequest::STATUS_REJECTED,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
            'rejection_reason' => $reason,
        ])->save();

        $this->notifyContractorOfDecision($request->refresh());
    }
}
