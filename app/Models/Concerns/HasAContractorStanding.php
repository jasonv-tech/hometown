<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\ContractorProfileChangeRequest;
use App\Models\ContractorVerificationDocument;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Where a contractor stands with the team: approved, verified for public jobs, and how complete their profile is. */
trait HasAContractorStanding
{
    /** The verification status saved; nothing when it is already that one. */
    public function moveToVerificationStatus(string $status): void
    {
        if (($this->contractor_verification_status ?? self::CONTRACTOR_VERIFICATION_STATUS_UNVERIFIED) !== $status) {
            $this->forceFill(['contractor_verification_status' => $status])->save();
        }
    }

    /**
     * Check if contractor is pending approval
     */
    public function isPendingApproval(): bool
    {
        return ($this->is_contractor === true) && $this->contractor_status === self::CONTRACTOR_STATUS_PENDING;
    }

    /**
     * Check if contractor is approved
     */
    public function isApprovedContractor(): bool
    {
        return ($this->is_contractor === true) && $this->contractor_status === self::CONTRACTOR_STATUS_APPROVED;
    }

    /**
     * Check if contractor is rejected
     */
    public function isRejectedContractor(): bool
    {
        return ($this->is_contractor === true) && $this->contractor_status === self::CONTRACTOR_STATUS_REJECTED;
    }

    /**
     * Can this contractor use their own CRM (network, referrals, quick
     * schedule, quotes, leads)? True for any active contractor account,
     * regardless of identity verification status. New signups → true.
     */
    public function hasActiveContractorAccount(): bool
    {
        if (($this->is_contractor !== true)) {
            return false;
        }

        // Account status defaults to 'active'; only suspended accounts are blocked. Falls back to legacy
        // contractor_status semantics for users who pre-date the migration in case the backfill missed any edge cases.
        $accountStatus = $this->contractor_account_status ?? self::CONTRACTOR_ACCOUNT_STATUS_ACTIVE;

        return $accountStatus === self::CONTRACTOR_ACCOUNT_STATUS_ACTIVE
            && $this->contractor_status !== self::CONTRACTOR_STATUS_REJECTED;
    }

    /**
     * Has this contractor passed identity verification? Required to be
     * matchable for public client jobs by the AI scheduler.
     */
    public function isVerifiedContractor(): bool
    {
        return ($this->is_contractor === true)
            && $this->contractor_verification_status === self::CONTRACTOR_VERIFICATION_STATUS_VERIFIED;
    }

    /**
     * True if this user is eligible to receive PUBLIC client jobs from the
     * AI scheduler. The single source of truth for ProviderSearchService.
     */
    public function canAcceptPublicJobs(): bool
    {
        return $this->is_contractor === true
            && $this->is_active === true
            && $this->hasActiveContractorAccount()
            && $this->isVerifiedContractor();
    }

    /**
     * Verification documents uploaded by this contractor (image / PDF).
     *
     * @return HasMany<ContractorVerificationDocument, $this>
     */
    public function verificationDocuments(): HasMany
    {
        return $this->hasMany(ContractorVerificationDocument::class);
    }

    /**
     * Pending profile change requests submitted by this contractor while
     * verified (queued until admin approves).
     *
     * @return HasMany<ContractorProfileChangeRequest, $this>
     */
    public function profileChangeRequests(): HasMany
    {
        return $this->hasMany(ContractorProfileChangeRequest::class);
    }

    /** @return BelongsTo<self, $this> */
    public function contractorReviewer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'contractor_reviewed_by');
    }

    /**
     * What the profile has and lacks, in the order the page lists them; a contractor's business counts too.
     *
     * @return array{percentage: float, missing: list<string>, completed: list<string>, is_complete: bool}
     */
    public function getProfileCompletion(): array
    {
        $checks = [
            'Phone number' => Typed::filled($this->phone) !== null,
            'Profile picture' => Typed::filled($this->profile_picture) !== null,
            'Timezone' => $this->timezone !== '',
            'Country' => $this->country !== '',
            ...($this->is_contractor === true ? $this->businessChecks() : []),
        ];
        $missing = array_keys(array_filter($checks, static fn (bool $done): bool => ! $done));
        $completed = array_keys(array_filter($checks));

        return [
            'percentage' => round(count($completed) / count($checks) * 100),
            'missing' => $missing,
            'completed' => $completed,
            'is_complete' => $missing === [],
        ];
    }

    public function hasCompletedContractorOnboarding(): bool
    {
        $progress = $this->contractorOnboardingProgress ?? $this->onboardingProgress;
        if ($progress?->is_completed === true) {
            return true;
        }

        $company = $this->company ?? $this->companies()->first();
        if (! $company instanceof Company || Typed::filled($company->service_area) === null || ($company->hourly_rate ?? 0.0) === 0.0) {
            return false;
        }

        return $company->relationLoaded('specialtySubtypes')
            ? $company->specialtySubtypes->isNotEmpty()
            : $company->specialtySubtypes()->exists();
    }

    /**
     * Pros waiting for the team: signed up with a real business name, and not
     * approved or rejected yet; robots, test accounts and old-site pros who have
     * not come back yet are not waiting. The approval queue lists these and the panel's
     * dashboard counts them, so the two agree.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function awaitingApproval(Builder $query): void
    {
        $query->where('is_contractor', true)
            ->where('contractor_status', self::CONTRACTOR_STATUS_PENDING)
            ->whereNull('left_out_of_numbers')
            // A pro brought over from the old site waits for them: they join the queue once they sign in or send a document.
            ->where(static fn (Builder $q): Builder => $q->whereNull('imported_from')
                ->orWhereNotNull('email_verified_at')
                ->orWhereHas('tokens')
                ->orWhereHas('verificationDocuments'))
            ->whereHas('companies', fn (\Illuminate\Contracts\Database\Query\Builder $c): \Illuminate\Contracts\Database\Query\Builder => $c->where('is_admin', false)
                ->whereNotNull('name')
                ->where('name', '!=', '')
                ->where('name', 'not like', "%'s Company")
                ->where('name', '!=', 'New Company'));
    }

    /** @return array<string, bool> */
    private function businessChecks(): array
    {
        $company = $this->companies()->first();
        if (! $company instanceof Company) {
            return ['Company profile' => false];
        }

        return [
            'Company profile' => true,
            'Company name' => Typed::filled($company->name) !== null,
            'Service area' => Typed::filled($company->service_area) !== null,
            'Hourly rate' => ($company->hourly_rate ?? 0.0) !== 0.0,
            'Specialties/services' => $company->specialtySubtypes->isNotEmpty(),
        ];
    }
}
