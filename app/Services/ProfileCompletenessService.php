<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContractorProfileChangeRequest;
use App\Models\User;

/**
 * Computes a structured projection of which user-profile fields are filled vs. missing. More in
 * docs/internal/audit/ProfileCompletenessService.md.
 *
 * @phpstan-type Candidate array{key: string, label: string, why: string, severity: string, filled: bool, display: ?string, focus_url: string}
 * @phpstan-type Projection array{filled: list<array{key: string, label: string, value: ?string, pending: bool}>, missing: list<array{key: string, label: string, why: string, severity: string, focus_url: string}>, percent: int, profile_kind: string}
 */
final class ProfileCompletenessService
{
    /**
     * Dual-profile users (contractors who also book services) see client-shaped completeness on the client
     * dashboard: the caller passes 'client' for that lens.
     *
     * @return Projection
     */
    public function projectFor(User $user, ?string $perspective = null): array
    {
        $isContractor = $user->is_contractor === true && $perspective !== 'client';
        $candidates = $this->candidates($user, $isContractor);
        $pending = $isContractor ? $this->pendingKeys($user) : [];

        $filled = [];
        $missing = [];
        foreach ($candidates as $c) {
            if ($c['filled'] || isset($pending[$c['key']])) {
                $filled[] = ['key' => $c['key'], 'label' => $c['label'], 'value' => $c['display'], 'pending' => ! $c['filled']];

                continue;
            }

            $missing[] = ['key' => $c['key'], 'label' => $c['label'], 'why' => $c['why'], 'severity' => $c['severity'], 'focus_url' => $c['focus_url']];
        }

        $total = count($candidates);

        return [
            'filled' => $filled,
            'missing' => $missing,
            'percent' => $total === 0 ? 100 : (int) round(count($filled) / $total * 100),
            'profile_kind' => $isContractor ? 'contractor' : 'client',
        ];
    }

    /**
     * A verified contractor's change to a critical field waits for admin review, and the field is not written until
     * then: it counts as filled (pending review) so the stepper does not ask twice.
     *
     * @return array<array-key, int>
     */
    private function pendingKeys(User $user): array
    {
        return array_flip(ContractorProfileChangeRequest::query()
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->pluck('field_diffs')
            ->flatMap(static fn (mixed $diff): array => array_keys(is_array($diff) ? $diff : []))
            ->unique()
            ->all());
    }

    /**
     * Each entry has a rationale (`why`) the AI can paraphrase, a severity (`required` blocks scheduling soft;
     * `recommended` is a nudge), and a `focus_url` so the AI's info_nudge lands on the right field.
     *
     * @return list<Candidate>
     */
    private function candidates(User $user, bool $isContractor): array
    {
        // The account page, as the fallback a nudge links to; the dashboard stepper opens a modal for most fields.
        $accountBase = $isContractor ? '/portal/account' : '/portal/client/account';

        return [...$this->accountFields($user, $isContractor, $accountBase), ...($isContractor ? $this->businessFields($user) : $this->addressFields($user, $accountBase))];
    }

    /** @return list<Candidate> */
    private function accountFields(User $user, bool $isContractor, string $accountBase): array
    {
        return [
            [
                'key' => 'first_name',
                'label' => 'First name',
                'why' => 'So we know what to call you in chat and on your appointments.',
                'severity' => 'required',
                'filled' => filled($user->first_name),
                'display' => $user->first_name,
                'focus_url' => "{$accountBase}?focus=first_name",
            ],
            [
                'key' => 'last_name',
                'label' => 'Last name',
                'why' => $isContractor
                    ? 'Shown to clients on quotes, invoices, and your public profile.'
                    : 'Helps contractors recognise you when they arrive.',
                'severity' => 'required',
                'filled' => filled($user->last_name),
                'display' => $user->last_name,
                'focus_url' => "{$accountBase}?focus=last_name",
            ],
            [
                'key' => 'phone',
                'label' => 'Phone number',
                'why' => $isContractor
                    ? 'So clients (and Hometown support) can reach you about ETAs, scheduling, or urgent jobs.'
                    : 'So your contractor can call or text about ETA, gate codes, or running late.',
                'severity' => 'required',
                'filled' => filled($user->phone),
                'display' => $user->phone,
                'focus_url' => "{$accountBase}?focus=phone",
            ],
        ];
    }

    /** @return list<Candidate> */
    private function addressFields(User $user, string $accountBase): array
    {
        $address = ($user->relationLoaded('defaultAddress') ? $user->defaultAddress : $user->defaultAddress()->first()) ?? $user->addresses()->first();

        return [
            [
                'key' => 'service_address',
                'label' => 'Service address',
                'why' => 'A street + city is how the contractor actually reaches the job site (ZIP alone is not enough).',
                'severity' => 'recommended',
                'filled' => $address !== null && filled($address->line1) && filled($address->city),
                'display' => $address?->line1,
                'focus_url' => "{$accountBase}?focus=address",
            ],
            [
                'key' => 'zipcode',
                'label' => 'ZIP code',
                'why' => 'Required to match you with contractors near you.',
                'severity' => 'required',
                'filled' => $address !== null && filled($address->zipcode),
                'display' => $address?->zipcode,
                'focus_url' => "{$accountBase}?focus=zipcode",
            ],
        ];
    }

    /**
     * Customer search hides a contractor without a real business name, a service area or a trade, so each of these
     * blocks public jobs; the service area also sets the area code of their business line.
     *
     * @return list<Candidate>
     */
    private function businessFields(User $user): array
    {
        $company = $user->relationLoaded('companies') ? $user->companies->first() : $user->companies()->first();
        $hasSpecialties = $company !== null && ($company->relationLoaded('specialtySubtypes') ? $company->specialtySubtypes->isNotEmpty() : $company->specialtySubtypes()->exists());

        return [
            [
                'key' => 'business_name',
                'label' => 'Business name',
                'why' => "Customers can't find or hire you until your business has a name.",
                'severity' => 'required_for_public_jobs',
                'filled' => $company !== null && filled($company->name) && $company->name !== "{$user->first_name}'s Company" && $company->name !== 'New Company',
                'display' => $company?->name,
                'focus_url' => '/portal/account?focus=business_name',
            ],
            [
                'key' => 'service_area',
                'label' => 'Service area',
                'why' => 'Sets your local phone number and shows you to nearby customers. Without it you get a non-local number and never appear in search.',
                'severity' => 'required_for_public_jobs',
                'filled' => $company !== null && filled($company->service_area),
                'display' => $company?->service_area,
                'focus_url' => '/portal/account?focus=service_area',
            ],
            [
                'key' => 'primary_specialty',
                'label' => 'Services',
                'why' => "Customers search by trade. Pick yours, or they won't find you for those jobs.",
                'severity' => 'required_for_public_jobs',
                'filled' => $hasSpecialties || ($company !== null && filled($company->primary_specialty)),
                'display' => $company?->primary_specialty,
                'focus_url' => '/portal/account?focus=services',
            ],
            [
                'key' => 'verification',
                'label' => 'Identity verification',
                'why' => 'Required before clients can book you publicly via the AI scheduler. Upload an ID + license to unlock public matching.',
                'severity' => 'required_for_public_jobs',
                'filled' => $user->isVerifiedContractor(),
                'display' => $user->contractor_verification_status,
                'focus_url' => '/portal/contractor/verification',
            ],
        ];
    }
}
