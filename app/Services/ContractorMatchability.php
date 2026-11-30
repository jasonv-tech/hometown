<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Company;
use App\Models\User;

/**
 * The one source of truth for what a contractor still needs before they can be approved. Customer search hard-filters
 * on these, so approving a profile that is missing any of them just makes a verified ghost nobody can find. More in
 * docs/internal/audit/ContractorMatchability.md.
 */
class ContractorMatchability
{
    /** What the team's queue calls each gap. */
    private const array FOR_THE_TEAM = [
        'business_name' => 'Business name',
        'service_area' => 'Service area',
        'zipcode' => 'ZIP code',
        'trade' => 'Trade',
        'email' => 'Verified email',
    ];

    /**
     * The gaps, each with the label a contractor would recognize. Empty means
     * ready to approve. Reads the companies and their trades when a list loaded
     * them, so the queue asks nothing per row.
     *
     * @return array<int, array{key: string, label: string}>
     */
    public function gaps(User $contractor): array
    {
        $company = $contractor->relationLoaded('companies')
            ? $contractor->companies->first(static fn (Company $c): bool => ! $c->is_admin) ?? $contractor->companies->first()
            : $contractor->companies()->where('is_admin', false)->first();
        $gaps = [];

        $name = trim((string) $company?->name);
        $placeholder = in_array($name, ['', 'New Company', "{$contractor->first_name}'s Company"], true);
        if ($placeholder) {
            $gaps[] = ['key' => 'business_name', 'label' => 'Your business name'];
        }

        if (blank($company?->service_area)) {
            $gaps[] = ['key' => 'service_area', 'label' => 'Your service area'];
        }

        if ($company === null || $company->latitude === null || $company->longitude === null) {
            $gaps[] = ['key' => 'zipcode', 'label' => 'Your ZIP code'];
        }

        $hasTrade = $company !== null && ($company->relationLoaded('specialtySubtypes')
            ? $company->specialtySubtypes->isNotEmpty()
            : $company->specialtySubtypes()->exists());
        if (! $hasTrade) {
            $gaps[] = ['key' => 'trade', 'label' => 'At least one trade or specialty'];
        }

        if ($contractor->email_verified_at === null) {
            $gaps[] = ['key' => 'email', 'label' => 'A verified email address'];
        }

        return $gaps;
    }

    /**
     * Just the labels, for a plain list to the pro.
     *
     * @return list<string>
     */
    public function missingLabels(User $contractor): array
    {
        return array_values(array_map(static fn (array $g): string => $g['label'], $this->gaps($contractor)));
    }

    /**
     * The same gaps, in the team's words.
     *
     * @return list<string>
     */
    public function teamLabels(User $contractor): array
    {
        return array_values(array_map(static fn (array $g): string => self::FOR_THE_TEAM[$g['key']] ?? $g['label'], $this->gaps($contractor)));
    }

    /**
     * The labels inside a sentence: "service area, ZIP code and trade". Each
     * starts lowercase unless it starts with an abbreviation.
     *
     * @param  list<string>  $labels
     */
    public static function inASentence(array $labels): string
    {
        $words = array_map(fn (string $label): string => preg_match('/^[A-Z][a-z]/', $label) === 1 ? lcfirst($label) : $label, $labels);
        $last = array_pop($words);

        return $words === [] ? (string) $last : implode(', ', $words).' and '.$last;
    }
}
