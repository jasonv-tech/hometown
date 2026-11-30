<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Models\ContractorVerificationDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/** A contractor's own verification upload. */
final readonly class SubmitVerificationDocumentAction
{
    public function __construct(
        private StoreVerificationDocumentAction $storeVerificationDocumentAction,
    ) {}

    public function execute(User $contractor, string $type, UploadedFile $file): ContractorVerificationDocument
    {
        if (($contractor->is_contractor !== true)) {
            abort(422, 'User is not a contractor.');
        }

        $doc = $this->storeVerificationDocumentAction->execute($contractor, $type, $file);
        $this->storeVerificationDocumentAction->queueForReview($contractor);

        return $doc;
    }
}
