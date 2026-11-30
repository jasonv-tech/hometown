<?php

declare(strict_types=1);

namespace App\Http\Resources\PublicApi;

use App\Domain\Pricing\QuoteStepRenderer;
use App\Models\Platform\ApiEstimate;
use App\Support\Typed;

/**
 * An estimate as the API returns it: money in cents of the estimate's currency,
 * the breakdown already written, and nothing internal.
 */
final class EstimateResource
{
    private const array SYMBOLS = ['EUR' => '€', 'GBP' => '£'];

    /** @return array<string, mixed> */
    public static function of(ApiEstimate $e): array
    {
        $head = [
            'id' => $e->public_id,
            'object' => 'estimate',
            'status' => $e->status,
            'environment' => $e->environment,
        ];
        $tail = [
            ...($e->api_tenant_customer_id === null ? [] : ['customer_id' => $e->customer?->public_id]),
            'metadata' => $e->metadata ?? (object) [],
            'created_at' => $e->created_at?->toIso8601String(),
        ];

        // A sandbox answer is its fixture, word for word.
        if ($e->input_kind === 'sandbox') {
            return [...$head, ...Typed::keyed($e->quote), ...$tail];
        }

        $quote = Typed::keyed($e->quote);
        $scope = Typed::keyed($e->scope);
        $symbol = self::SYMBOLS[$e->currency] ?? '$';

        return [
            ...$head,
            'region' => $e->region_code,
            'currency' => $e->currency,
            'locale' => $e->locale,
            'locale_fallback' => $e->locale_fallback,
            'task' => self::taskOf($scope, $quote),
            'scope' => $scope !== [] ? [
                'quantity' => $quote['quantity'] ?? $scope['quantity'] ?? null,
                'crew_size' => $quote['crew_size'] ?? $scope['crew_size'] ?? null,
                'confidence' => $scope['confidence'] ?? null,
            ] : null,
            'labor' => $quote !== [] ? self::labor($quote) : null,
            'price' => $quote !== [] ? ['min_cents' => $e->price_min_cents, 'max_cents' => $e->price_max_cents] : null,
            'calendar' => $quote['calendar'] ?? null,
            'steps' => array_map(fn (string $step): array => ['text' => str_replace('$', $symbol, $step)], self::steps($quote, (string) $e->locale)),
            'extras' => array_map(self::extraOf(...), array_values(array_filter(Typed::list($e->extras), is_array(...)))),
            'unpriced' => (array) ($e->unpriced ?? []),
            'question' => $e->question,
            ...($e->status === 'failed' ? ['error' => ['code' => $e->decline_reason, 'detail' => self::failure((string) $e->decline_reason, (string) $e->region_code)]] : []),
            'usage' => ['model_calls' => $e->model_calls, 'credits' => $e->credits_charged],
            ...$tail,
        ];
    }

    /**
     * The task the engine priced, or none for work it does not do.
     *
     * @param  array<string, mixed>  $scope
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>|null
     */
    private static function taskOf(array $scope, array $quote): ?array
    {
        if ($scope === [] || ($scope['task'] ?? 'unsupported') === 'unsupported') {
            return null;
        }

        return [
            'slug' => $scope['task'],
            'trade' => $scope['trade'] ?? null,
            'action' => $scope['action'] ?? null,
            'unit' => $scope['unit'] ?? null,
            'exact_match' => $quote['exact_match'] ?? (($scope['confidence'] ?? 'low') !== 'low'),
        ];
    }

    /**
     * @param  array<mixed>  $extra
     * @return array<string, mixed>
     */
    private static function extraOf(array $extra): array
    {
        return [
            'task' => ['slug' => ($extra['task_slug'] ?? null)],
            'labor' => self::labor(Typed::keyed($extra)),
            'price' => ['min_cents' => (int) round(Typed::float($extra['price_min'] ?? null) * 100), 'max_cents' => (int) round(Typed::float($extra['price_max'] ?? null) * 100)],
        ];
    }

    /**
     * The breakdown in the estimate's language. English, and estimates stored before the step keys
     * existed, keep the text the engine wrote.
     *
     * @param  array<string, mixed>|null  $quote
     * @return list<string>
     */
    private static function steps(?array $quote, string $locale): array
    {
        $english = array_values(array_filter((array) ($quote['steps'] ?? []), is_string(...)));
        $keys = QuoteStepRenderer::stored($quote['step_keys'] ?? null);
        // An estimate stored before the step keys existed keeps the engine's own text.
        if ($keys === []) {
            return $english;
        }

        return resolve(QuoteStepRenderer::class)->render($keys, $english, $locale)['steps'];
    }

    /** Why an async estimate failed, as the request would have said it in mode sync. */
    private static function failure(string $code, string $region): string
    {
        return match ($code) {
            'model_unavailable' => 'The estimator did not answer in time. Send the request again with a new Idempotency-Key; nothing was charged.',
            'unsupported_in_region' => "This job is not priced in {$region} yet. Nothing was charged.",
            default => 'Something went wrong on our side and nothing was charged. Quote the estimate id if you contact us.',
        };
    }

    /**
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    private static function labor(array $quote): array
    {
        return [
            'hours' => ($quote['labor_hours'] ?? null),
            'elapsed_hours' => ($quote['elapsed_hours'] ?? null),
            'hourly_rate_cents' => (int) round(Typed::float($quote['hourly_rate'] ?? null) * 100),
            'rate_source' => ($quote['rate_source'] ?? null),
            'by_the_hour' => $quote['by_the_hour'] ?? false,
        ];
    }
}
