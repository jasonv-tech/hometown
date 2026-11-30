<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Contracts\Pricing\HourlyRateResolverContract;
use App\Enums\RateSource;
use App\Models\Company;
use App\Models\TaskRate;
use App\Models\UserSkill;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Override;

/**
 * A business on the site: the owner's rate for this skill, then the shop rate,
 * then what the trade normally charges. Moved here from PricingEngine line for line;
 * tests/Feature/Pricing/GoldenQuotesTest holds it to the same answers.
 */
final readonly class CompanyRateResolver implements HourlyRateResolverContract
{
    public function __construct(private ?Company $company = null) {}

    /**
     * `user_skills.hourly_rate` is filled in during onboarding, per trade, and
     * reading it is most of why a quote is the contractor's price rather than a
     * national average.
     *
     * @return array{0: float, 1: string}
     */
    #[Override]
    public function resolve(TaskRate $rate): array
    {
        $owner = $this->company?->owner;

        if ($owner !== null) {
            $skillRate = UserSkill::query()
                ->where('user_id', $owner->id)
                ->whereNotNull('hourly_rate')
                ->where('hourly_rate', '>', 0)
                ->whereHas('specialtySubtype', function (Builder $q) use ($rate): void {
                    // Match the trade by name or tag rather than by id: the
                    // specialty seeder re-creates its rows with new ids, so an
                    // id stored anywhere goes stale on the next reseed.
                    $needle = str_replace('_', ' ', $rate->trade);
                    $q->where('name', 'like', '%'.$needle.'%')
                        ->orWhereJsonContains('tags', $rate->trade)
                        ->orWhereJsonContains('tags', $needle);
                })
                ->orderByDesc('hourly_rate')
                ->value('hourly_rate');

            if (Typed::float($skillRate) > 0) {
                return [Typed::float($skillRate), RateSource::Skill->value];
            }
        }

        $companyRate = (float) ($this->company->hourly_rate ?? 0.0);
        if ($companyRate > 0) {
            return [$companyRate, RateSource::Company->value];
        }

        // No rate set anywhere. What this trade normally charges, not the floor:
        // the floor underprices every contractor who never filled in a rate.
        return [$rate->usualHourly(), RateSource::Typical->value];
    }
}
