<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Actions\Contractors\Concerns\ReviewsAVerification;
use App\Exceptions\Domain\ApprovalRefused;
use App\Mail\ContractorApprovedMail;
use App\Models\ContractorVerificationDocument;
use App\Models\User;
use App\Services\ContractorMatchability;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Admin approves the contractor, through either queue: customers are told */
final readonly class ApproveContractorAction
{
    use ReviewsAVerification;

    public function __construct(
        private ReadIdVerificationStatusAction $readIdVerificationStatusAction,
    ) {}

    /**
     * Admin approves the contractor, through either queue: customers are told the pros they book are verified by the
     * team. A profile missing what customer search needs, or a pro with no acceptable ID, is refused unless the team
     * goes ahead anyway ($despiteGaps, $withoutId). More in docs/internal/audit/ApproveContractorAction.md.
     *
     * @throws ApprovalRefused
     */
    public function execute(User $contractor, User $admin, ?string $note = null, bool $despiteGaps = false, bool $withoutId = false): void
    {
        $this->guardReview($admin, $contractor);

        $matchability = resolve(ContractorMatchability::class);
        $gaps = $matchability->teamLabels($contractor);
        $id = $this->readIdVerificationStatusAction->execute($contractor);
        if ($gaps !== [] && ! $despiteGaps) {
            throw new ApprovalRefused("{$contractor->first_name} can’t be approved yet. Missing: ".ContractorMatchability::inASentence($gaps).'.');
        }

        if (in_array($id, ['none', 'rejected'], true) && ! $withoutId) {
            throw new ApprovalRefused("{$contractor->first_name} hasn’t sent an ID we can accept.");
        }

        $leftForThePro = $matchability->missingLabels($contractor);

        DB::transaction(function () use ($contractor, $admin, $note): void {
            $contractor->verificationDocuments()
                ->where('status', ContractorVerificationDocument::STATUS_PENDING)
                ->update([
                    'status' => ContractorVerificationDocument::STATUS_APPROVED,
                    'reviewed_at' => now(),
                    'reviewed_by' => $admin->id,
                ]);

            $contractor->forceFill([
                'verification_reviewed_at' => now(),
                'verification_reviewed_by' => $admin->id,
                'verification_rejection_reason' => null,
                // Save admin freeform notes when provided. Empty string = clear previous note.
                'admin_verification_notes' => $note !== null && trim($note) !== ''
                    ? trim($note)
                    : $contractor->admin_verification_notes,
            ])->save();

            $contractor->moveToVerificationStatus(User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED);

            // Activate the account and its companies here, not in the caller. Phase 9 keeps companies.is_active=false
            // until an admin approves, and PendingContractorController::approve was the only place that ever flipped
            // it. More in docs/internal/audit/ApproveContractorAction.md.
            $contractor->forceFill(['is_active' => true, 'is_dual_profile' => true])->save();
            $contractor->companies()->where('is_admin', false)->update(['is_active' => true]);
        });

        // Bust the matching cache so the verified contractor appears in
        // /portal/chat searches without waiting for the 5-minute TTL.
        $this->flushMatchingCache();

        try {
            Mail::to($contractor->email)->send(new ContractorApprovedMail($contractor, $leftForThePro));
        } catch (Throwable $throwable) {
            Log::error('Failed to send contractor approval email', ['contractor_id' => $contractor->id, 'error' => $throwable->getMessage()]);
        }
    }
}
