<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Actions\Contractors\Concerns\ReviewsAVerification;
use App\Mail\ContractorRejectedMail;
use App\Models\ContractorVerificationDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Admin rejects with a required reason, through either queue. Pending docs */
final class RejectContractorAction
{
    use ReviewsAVerification;

    /**
     * Admin rejects with a required reason, through either queue. Pending docs
     * flip to rejected, their business stays out of search until they apply
     * again, and they are emailed the reason.
     */
    public function execute(User $contractor, User $admin, string $reason): void
    {
        $this->guardReview($admin, $contractor);

        $reason = trim($reason);
        if ($reason === '') {
            abort(422, 'A rejection reason is required so the contractor knows what to fix.');
        }

        DB::transaction(function () use ($contractor, $admin, $reason): void {
            $contractor->verificationDocuments()
                ->where('status', ContractorVerificationDocument::STATUS_PENDING)
                ->update([
                    'status' => ContractorVerificationDocument::STATUS_REJECTED,
                    'reviewed_at' => now(),
                    'reviewed_by' => $admin->id,
                    'rejection_reason' => $reason,
                ]);

            $contractor->forceFill([
                'verification_reviewed_at' => now(),
                'verification_reviewed_by' => $admin->id,
                'verification_rejection_reason' => $reason,
            ])->save();

            $contractor->moveToVerificationStatus(User::CONTRACTOR_VERIFICATION_STATUS_REJECTED);

            $contractor->companies()->where('is_admin', false)->update(['is_active' => false]);
        });

        $this->flushMatchingCache();

        try {
            Mail::to($contractor->email)->send(new ContractorRejectedMail($contractor, $reason));
        } catch (Throwable $throwable) {
            Log::error('Failed to send contractor rejection email', ['contractor_id' => $contractor->id, 'error' => $throwable->getMessage()]);
        }
    }
}
