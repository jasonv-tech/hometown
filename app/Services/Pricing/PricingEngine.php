<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Contracts\Pricing\HourlyRateResolverContract;
use App\Domain\Pricing\PricingProfile;
use App\Domain\Pricing\Quote;
use App\Models\Company;
use App\Models\TaskRate;
use App\Support\Typed;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Hours times rate, and nothing else: no model, no network, no prompt, so every step can be checked on paper. It
 * declines (null) instead of throwing, and refuses a scope it cannot price honestly. The cases that shaped each refusal
 * are in docs/internal/audit/PricingEngine.md.
 */
final readonly class PricingEngine
{
    public function __construct(
        private TaskResolver $resolver = new TaskResolver,
        private GeneralWorkQuote $general = new GeneralWorkQuote,
        private TradeBandQuote $band = new TradeBandQuote,
    ) {}

    /**
     * For a business on the site pass its Company (or nothing, for the going rate); for an API tenant, the
     * PricingProfile Estimator builds.
     *
     * @param  array<string, mixed>  $scope  trade, action, task, unit, quantity, crew_size, each read as it is typed
     */
    public function quote(array $scope, Company|PricingProfile|null $for = null): ?Quote
    {
        try {
            return $this->build($scope, $for);
        } catch (Throwable $throwable) {
            // Never take the site down over a price: the caller falls through to the path that was there before.
            Log::warning('[PricingEngine] declined to quote', ['scope' => $scope, 'error' => $throwable->getMessage()]);

            return null;
        }
    }

    /**
     * A job the customer could not measure, priced from the hours on site the extractor estimated, in half hours and
     * within the configured bounds. Null when the task is not a real row or the hours are not a number.
     *
     * @param  array<string, mixed>  $scope  task and crew_size
     */
    public function quoteByHours(array $scope, float $hours, Company|PricingProfile|null $for = null): ?Quote
    {
        try {
            $task = Typed::filled($scope['task'] ?? null);
            $rate = $task !== null ? TaskRate::quotable()->where('slug', $task)->first() : null;
            $rate = $rate !== null ? $this->inRegion($rate, $for) : null;
            if (! $rate instanceof TaskRate || ! is_finite($hours) || $hours <= 0) {
                return null;
            }

            $bounds = config('pricing.engine.unmeasured');
            $hours = round(max(Typed::float(data_get($bounds, 'min_hours', 1)), min(Typed::float(data_get($bounds, 'max_hours', 40)), $hours)) * 2) / 2;
            // The crew the customer's job needs, not the row's: a siding install crew of two is not who patches three boards.
            $crew = max(1, Typed::int($scope['crew_size'] ?? 1));

            return $this->price($rate, $for, new PricedWork($rate, $hours, round($hours * $crew, 2), $hours, $crew, 0.0, '', true, true));
        } catch (Throwable $throwable) {
            Log::warning('[PricingEngine] declined to quote by the hour', ['scope' => $scope, 'hours' => $hours, 'error' => $throwable->getMessage()]);

            return null;
        }
    }

    /** @param  array<string, mixed>  $scope */
    private function build(array $scope, Company|PricingProfile|null $for): ?Quote
    {
        $rate = $this->rowFor($scope, $for);
        if (! $rate instanceof TaskRate || $this->namesAThingNotAJob($scope, $rate)) {
            return null;
        }

        $quantity = $this->measuredQuantity($scope, $rate);
        if ($quantity === null) {
            return null;
        }

        $crew = max(1, Typed::int($scope['crew_size'] ?? $rate->crew_size));
        $laborHours = $rate->laborHours($quantity, $crew);
        // Crew changes the calendar, never the cost: the hours on site shrink, with 5 % lost per extra person.
        $elapsed = $crew === 1 ? $laborHours : round(($laborHours / $crew) * (1 + 0.05 * ($crew - 1)), 2);

        return $this->price($rate, $for, new PricedWork($rate, $quantity, $laborHours, $elapsed, $crew, 0.0, '', $this->isExact($scope, $rate)));
    }

    /** The rate that prices the work, then general contractor work by the owner's rule and every other trade by its band. */
    private function price(TaskRate $rate, Company|PricingProfile|null $for, PricedWork $work): ?Quote
    {
        [$hourly, $rateSource] = $this->ratesFor($for)->resolve($rate);
        $work = $work->withRate($hourly, $rateSource);

        return $this->isGeneralWork($rate) && $this->usesGeneralRule($for) ? $this->general->price($work) : $this->band->price($work);
    }

    /**
     * The row the scope names: the extractor's task as given, since it picked it from real rows, or the resolver's
     * reading of a hand-built trade and action. Then as it reads in the profile's region.
     *
     * @param  array<string, mixed>  $scope
     */
    private function rowFor(array $scope, Company|PricingProfile|null $for): ?TaskRate
    {
        $task = Typed::filled($scope['task'] ?? null);
        $rate = $task !== null
            ? TaskRate::quotable()->where('slug', $task)->first()
            : $this->resolver->resolve(Typed::string($scope['trade'] ?? ''), Typed::string($scope['action'] ?? ''), Typed::stringOrNull($scope['unit'] ?? null));

        return $rate !== null ? $this->inRegion($rate, $for) : null;
    }

    /**
     * An enum answer the extractor itself marked low confidence is the closest general task, not a calculation.
     *
     * @param  array<string, mixed>  $scope
     */
    private function isExact(array $scope, TaskRate $rate): bool
    {
        return Typed::filled($scope['task'] ?? null) !== null
            ? ($scope['confidence'] ?? 'high') !== 'low'
            : $this->resolver->isExact($rate, Typed::string($scope['trade'] ?? ''), Typed::string($scope['action'] ?? ''));
    }

    /**
     * "100 linear feet of fence" with no verb: refused when the trade offers more than one job, or the extractor was
     * not sure of the trade either.
     *
     * @param  array<string, mixed>  $scope
     */
    private function namesAThingNotAJob(array $scope, TaskRate $rate): bool
    {
        if (Typed::filled($scope['task'] ?? null) === null || ($scope['action_stated'] ?? true) !== false) {
            return false;
        }

        $siblings = TaskRate::quotable()->where('trade', $rate->trade)->count();
        if ($siblings <= 1 && ($scope['confidence'] ?? 'high') !== 'low') {
            return false;
        }

        Log::info('[PricingEngine] the customer named a thing, not a job', ['task' => $rate->slug, 'trade' => $rate->trade, 'actions_available' => $siblings]);

        return true;
    }

    /**
     * The quantity to multiply by: one of a thing counted whole when none was given, never a guessed length, area or
     * room count, never a number above the unit's ceiling, and one visit however many the model counted.
     *
     * @param  array<string, mixed>  $scope
     */
    private function measuredQuantity(array $scope, TaskRate $rate): ?float
    {
        $quantity = $this->quantity($scope);
        $quantity = $quantity !== null && $quantity <= 0 ? $this->whenUnmeasured($scope, $rate) : $quantity;
        if ($quantity === null || $this->isNotACountOf($rate, $quantity)) {
            return null;
        }

        if ($rate->unit === 'visit' && $quantity > 1) {
            Log::info('[PricingEngine] a visit is one visit', ['task' => $rate->slug, 'model_said' => $quantity]);

            return 1.0;
        }

        return $quantity;
    }

    /**
     * No size given: one, for work counted in whole things, unless the extractor asked how many.
     *
     * @param  array<string, mixed>  $scope
     */
    private function whenUnmeasured(array $scope, TaskRate $rate): ?float
    {
        if (in_array($rate->unit, ['linear_foot', 'sq_ft', 'room'], true)) {
            return null;
        }

        $asked = trim(Typed::string($scope['clarification'] ?? ''));

        return $asked !== '' && $rate->unit !== 'visit' ? null : 1.0;
    }

    /** A number above the unit's ceiling is not a measurement of it: the assistant asks for the count instead. */
    private function isNotACountOf(TaskRate $rate, float $quantity): bool
    {
        $ceiling = Typed::float(data_get(config('pricing.engine.quantity_ceiling'), $rate->unit, 0));
        if ($ceiling <= 0 || $quantity <= $ceiling || $rate->unit === 'visit') {
            return false;
        }

        Log::info('[PricingEngine] that is not a count of these', ['task' => $rate->slug, 'unit' => $rate->unit, 'model_said' => $quantity, 'ceiling' => $ceiling]);

        return true;
    }

    /**
     * A quantity that is really a number, or null: a cast turns an array or true into 1.0 and "1e400" into INF. None
     * given reads as 0, which the caller handles per unit; above 100,000 is a typo or an attack.
     *
     * @param  array<string, mixed>  $scope
     */
    private function quantity(array $scope): ?float
    {
        $raw = $scope['quantity'] ?? 0;
        if (! is_int($raw) && ! is_float($raw) && (! is_string($raw) || ! is_numeric($raw))) {
            return null;
        }

        $value = (float) $raw;

        return is_finite($value) && $value <= 100_000 ? $value : null;
    }

    private function isGeneralWork(TaskRate $rate): bool
    {
        $labor = config('pricing.engine.labor');

        return in_array((string) $rate->specialty_slug, (array) data_get($labor, 'general_specialties', []), true)
            || in_array($rate->slug, (array) data_get($labor, 'general_tasks', []), true);
    }

    /** The owner's rule for general work prices Hometown's quotes; a tenant's go by the trade's band. */
    private function usesGeneralRule(Company|PricingProfile|null $for): bool
    {
        return ! $for instanceof PricingProfile || $for->generalRule;
    }

    /** Whose rate prices the task: a business on the site, the going rate, or the profile's resolver. */
    private function ratesFor(Company|PricingProfile|null $for): HourlyRateResolverContract
    {
        return $for instanceof PricingProfile ? $for->rates : new CompanyRateResolver($for);
    }

    /**
     * The row as it reads in the profile's region: Hometown's region prices from the base row, any other only from an
     * approved regional row; an API tenant's own hours for the task go over that.
     */
    private function inRegion(TaskRate $rate, Company|PricingProfile|null $for): ?TaskRate
    {
        if (! $for instanceof PricingProfile) {
            return $rate;
        }

        $row = $for->isHometownRegion() ? $rate : resolve(RegionalRates::class)->overlay($rate, $for->regionCode);

        return $row !== null && $for->rates instanceof TenantRateResolver ? $for->rates->overlay($row) : $row;
    }
}
