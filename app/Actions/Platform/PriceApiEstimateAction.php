<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Actions\Credits\ReleaseCreditHoldAction;
use App\Contracts\Pricing\EstimatorContract;
use App\Domain\Pricing\EstimateRequest;
use App\Domain\Pricing\EstimateResult;
use App\Domain\Pricing\Quote;
use App\Domain\Pricing\QuoteStepRenderer;
use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantTaskRate;
use App\Models\Platform\CreditHold;
use App\Services\Pricing\Profiles;
use Throwable;

/**
 * Asks the estimator and turns its answer into the columns of an estimate, the same way for a request in
 * sync mode and for RunApiEstimateJob. An answer that cannot be charged gives the held credits back and
 * throws the Problem the API answers with; ChargeApiEstimateAction charges the hold once the row is saved.
 */
final readonly class PriceApiEstimateAction
{
    public function __construct(private EstimatorContract $estimator, private ReleaseCreditHoldAction $release, private QuoteStepRenderer $steps) {}

    /**
     * @param  array{0: string, 1: string, 2: string}  $where  region, currency and locale
     * @param  array{crew_size?: int|null, include_extras?: bool|null, hourly_rate?: float|int|string|null}  $options
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<string>  $photoUrls
     * @return array{status: string, decline_reason: string|null, locale_fallback: string|null, vision_description: array<string, mixed>|null, scope: array<string, mixed>|null, quote: array<string, mixed>|null, extras: list<array<string, mixed>>, unpriced: list<string>, question: string|null, price_min_cents: int|null, price_max_cents: int|null, labor_hours: float|null, credits_charged: int, model_calls: int, latency_ms: int}
     *
     * @throws Problem
     */
    public function execute(ApiTenant $tenant, array $where, ?string $text, array $messages, array $photoUrls, array $options, ?CreditHold $held, int $credits, int $started, string $environment): array
    {
        [$region, , $locale] = $where;
        $result = $this->ask($tenant, $environment, $where, new EstimateRequest($text, $messages, $photoUrls, isset($options['crew_size']) ? (int) $options['crew_size'] : null, (bool) ($options['include_extras'] ?? true)), $options, $held);

        if ($result->status === EstimateResult::FAILED) {
            $this->release->execute($held);
            throw Problem::make('model_unavailable', 'The estimator did not answer. Try again in a few seconds with the same Idempotency-Key; nothing was charged.', headers: ['Retry-After' => '5']);
        }

        if ($result->declineReason === 'unsupported_in_region') {
            $this->release->execute($held);
            throw Problem::make('unsupported_in_region', "This job is not priced in {$region} yet.", 'region');
        }

        return $this->columns($result, $locale, $held instanceof CreditHold ? $credits : 0, $started);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<string, mixed>
     */
    private static function fields(array $values): array
    {
        $fields = [];
        foreach ($values as $name => $value) {
            $fields[(string) $name] = $value;
        }

        return $fields;
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $where
     * @param  array{crew_size?: int|null, include_extras?: bool|null, hourly_rate?: float|int|string|null}  $options
     *
     * @throws Problem
     */
    private function ask(ApiTenant $tenant, string $environment, array $where, EstimateRequest $request, array $options, ?CreditHold $held): EstimateResult
    {
        [$region, , $locale] = $where;
        $rows = ApiTenantTaskRate::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('environment', $environment)->get();
        try {
            return $this->estimator->estimate($request, Profiles::forTenant($region, $locale, $tenant->hourly_rate, isset($options['hourly_rate']) ? (float) $options['hourly_rate'] : null, array_values($rows->all())));
        } catch (Throwable $throwable) {
            $this->release->execute($held);
            report($throwable);
            throw Problem::make('internal_error', 'Something went wrong on our side. Quote the request_id if you contact us.');
        }
    }

    /** @return array{status: string, decline_reason: string|null, locale_fallback: string|null, vision_description: array<string, mixed>|null, scope: array<string, mixed>|null, quote: array<string, mixed>|null, extras: list<array<string, mixed>>, unpriced: list<string>, question: string|null, price_min_cents: int|null, price_max_cents: int|null, labor_hours: float|null, credits_charged: int, model_calls: int, latency_ms: int} */
    private function columns(EstimateResult $result, string $locale, int $credits, int $started): array
    {
        $quote = $result->quote;

        return [
            'status' => $result->status,
            'decline_reason' => $result->declineReason,
            'locale_fallback' => ! $quote instanceof Quote || str_starts_with($locale, 'en') ? null : $this->steps->render($quote->stepKeys, $quote->steps, $locale)['fallback'],
            'vision_description' => $result->vision,
            'scope' => $result->scope,
            'quote' => $quote instanceof Quote ? self::fields([...$quote->toArray(), 'quantity' => $quote->quantity, 'unit' => $quote->unit]) : null,
            'extras' => array_values(array_map(static fn (Quote $extra): array => self::fields($extra->toArray()), $result->extras)),
            'unpriced' => $result->unpriced,
            'question' => $result->question,
            'price_min_cents' => $quote instanceof Quote ? (int) round($quote->priceMin * 100) : null,
            'price_max_cents' => $quote instanceof Quote ? (int) round($quote->priceMax * 100) : null,
            'labor_hours' => $quote?->laborHours,
            'credits_charged' => $credits,
            'model_calls' => $result->modelCalls,
            'latency_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
        ];
    }
}
