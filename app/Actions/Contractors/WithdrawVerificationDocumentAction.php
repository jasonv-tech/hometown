<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Models\ContractorVerificationDocument;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/** Contractor removes a document they uploaded but that hasn't been */
final class WithdrawVerificationDocumentAction
{
    /**
     * Contractor removes a document they uploaded but that hasn't been
     * reviewed yet. After deletion, if no docs remain, contractor flips
     * back to 'unverified'.
     */
    public function execute(User $contractor, ContractorVerificationDocument $doc): void
    {
        abort_unless($doc->user_id === $contractor->id, 403);
        abort_unless($doc->status === ContractorVerificationDocument::STATUS_PENDING, 422,
            'This document has already been reviewed and cannot be removed.');

        Storage::disk('local')->delete($doc->file_path);
        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();

        if ($contractor->verificationDocuments()->count() === 0
            && $contractor->contractor_verification_status === User::CONTRACTOR_VERIFICATION_STATUS_UNDER_REVIEW
        ) {
            $contractor->moveToVerificationStatus(User::CONTRACTOR_VERIFICATION_STATUS_UNVERIFIED);
        }
    }
}
