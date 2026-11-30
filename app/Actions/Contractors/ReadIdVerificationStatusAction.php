<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Models\ContractorVerificationDocument;
use App\Models\User;

/** The front of their ID, as the team last saw it: approved, to_review, */
final class ReadIdVerificationStatusAction
{
    /**
     * The front of their ID, as the team last saw it: approved, to_review,
     * rejected, or none when they never sent one.
     */
    public function execute(User $contractor): string
    {
        $fronts = ($contractor->relationLoaded('verificationDocuments')
            ? $contractor->verificationDocuments
            : $contractor->verificationDocuments()->get(['id', 'user_id', 'type', 'status']))
            ->where('type', ContractorVerificationDocument::TYPE_ID_FRONT);

        return match (true) {
            $fronts->contains('status', ContractorVerificationDocument::STATUS_APPROVED) => 'approved',
            $fronts->contains('status', ContractorVerificationDocument::STATUS_PENDING) => 'to_review',
            $fronts->contains('status', ContractorVerificationDocument::STATUS_REJECTED) => 'rejected',
            default => 'none',
        };
    }
}
