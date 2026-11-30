<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Actions\Contractors\Concerns\ReviewsAVerification;
use App\Models\ContractorVerificationDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/** Admin uploads a verification document on behalf of the contractor, useful when */
final readonly class UploadDocumentForContractorAction
{
    use ReviewsAVerification;

    public function __construct(
        private StoreVerificationDocumentAction $storeVerificationDocumentAction,
    ) {}

    /**
     * Admin uploads a verification document on behalf of the contractor, useful when the contractor mailed/emailed a
     * paper license that the admin scans for them. The doc is created with `uploaded_by_admin_id` set so audit logs
     * distinguish admin-uploaded from contractor-uploaded artifacts.
     */
    public function execute(User $contractor, User $admin, string $type, UploadedFile $file): ContractorVerificationDocument
    {
        $this->guardReview($admin, $contractor);

        $doc = $this->storeVerificationDocumentAction->execute($contractor, $type, $file, $admin);
        $this->storeVerificationDocumentAction->queueForReview($contractor);

        return $doc;
    }
}
