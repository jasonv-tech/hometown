<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Contracts\Services\AiIntentExtractorContract;
use App\Contracts\Services\LlmClientContract;
use App\Contracts\Services\ProviderSearchServiceContract;
use App\Models\CallIntakeEvent;
use App\Models\Company;
use App\Services\SchedulingService;
use App\Support\Typed;
use Illuminate\Support\Facades\Cache;

/**
 * What the Call Panel tells a caller: the pros in their ZIP, the price, and the first open times. The price comes from the
 * same pricing the chat uses; a big job skips it and the rep offers the free estimate visit. Each answer is kept a minute.
 */
final readonly class QuoteCallAction
{
    public function __construct(
        private ProviderSearchServiceContract $search,
        private SchedulingService $scheduling,
        private LlmClientContract $llm,
        private AiIntentExtractorContract $intentExtractor,
    ) {}

    /** @return array{contractors_in_zone: int, suggestions: list<array<string, mixed>>, slots: list<mixed>, price_range: array{low: int|null, high: int|null}, fallback: string|null, scope: array<string, mixed>} */
    public function execute(string $zipcode, string $serviceType, ?string $description = null, ?int $slotCount = null, ?int $repUserId = null, ?int $preferredCompanyId = null): array
    {
        $slots = $slotCount !== null && $slotCount > 0 ? $slotCount : 3;
        $said = $description ?? '';
        $scope = $this->intentExtractor->classifyScope($said);
        $key = 'call_quote:'.md5(serialize([$zipcode, $serviceType, substr($said, 0, 80), $slots, $preferredCompanyId, $scope]));
        /** @var array{contractors_in_zone: int, suggestions: list<array<string, mixed>>, slots: list<mixed>, price_range: array{low: int|null, high: int|null}, fallback: string|null, scope: array<string, mixed>} $quote */
        $quote = Cache::remember($key, 60, fn (): array => $this->quote($zipcode, $serviceType, $said, $slots, $preferredCompanyId, $scope));
        if ($repUserId !== null) {
            CallIntakeEvent::record(CallIntakeEvent::TYPE_QUOTE, $repUserId, null, [
                'zipcode' => $zipcode, 'service_type' => $serviceType, 'contractors_in_zone' => $quote['contractors_in_zone'],
                'slot_count' => count($quote['slots']), 'fallback' => $quote['fallback'], 'scope' => $quote['scope'],
            ]);
        }

        return $quote;
    }

    /**
     * @param  array{size: 'small'|'medium'|'large', reasons: string[], estimate_required: bool}  $scope
     * @return array{contractors_in_zone: int, suggestions: list<array<string, mixed>>, slots: list<mixed>, price_range: array{low: int|null, high: int|null}, fallback: string|null, scope: array<string, mixed>}
     */
    private function quote(string $zipcode, string $serviceType, string $said, int $slots, ?int $preferredCompanyId, array $scope): array
    {
        $priced = ! $scope['estimate_required'] && $serviceType !== '' ? $this->llm->generatePricingOnly($zipcode, $serviceType, $said) : [];
        // The same search the chat runs: it saves a package from the price and proposes times.
        $found = $this->search->search(serviceType: $serviceType, zipcode: $zipcode, possibleTags: $this->tags($said), aiGenerated: $priced);
        $options = $found['options'];
        if ($preferredCompanyId !== null) {
            usort($options, static fn (array $a, array $b): int => (Typed::int($b['company_id'] ?? null) === $preferredCompanyId) <=> (Typed::int($a['company_id'] ?? null) === $preferredCompanyId));
        }

        $admin = Company::query()->where('is_admin', true)->value('id');
        $admin = is_int($admin) ? $admin : null;

        $pros = array_filter($options, static fn (array $option): bool => $admin === null || Typed::int($option['company_id'] ?? null) !== $admin);
        $top = $options[0] ?? null;
        $times = $top === null ? [] : $this->scheduling->proposeTimes(listingId: $this->id($top['listing_id'] ?? null), count: $slots, companyId: $this->id($top['company_id'] ?? null));
        $price = $scope['estimate_required'] ? ['low' => null, 'high' => null] : $this->price($priced, $options);

        return [
            'contractors_in_zone' => count($pros), 'suggestions' => array_map(fn (array $option): array => $this->suggestion($option, $price, $admin), $options),
            'slots' => array_values(array_slice($times, 0, $slots)), 'price_range' => $price, 'fallback' => $pros === [] ? 'hometown-4bd' : null, 'scope' => $scope,
        ];
    }

    /**
     * The headline price is the pricing's, as the customer would read it in the chat; the top option's first package only
     * when the pricing was skipped or failed, as the search then saved one at its default.
     *
     * @param  array<string, mixed>  $priced
     * @param  list<array<array-key, mixed>>  $options
     * @return array{low: int|null, high: int|null}
     */
    private function price(array $priced, array $options): array
    {
        $low = $this->id($priced['estimated_price_min'] ?? null);
        $high = $this->id($priced['estimated_price_max'] ?? null);
        if ($low !== null || $high !== null) {
            return ['low' => $low, 'high' => $high];
        }

        foreach ($options as $option) {
            [$low, $high] = $this->packagePrice($option);
            if ($low !== null || $high !== null) {
                return ['low' => $low, 'high' => $high ?? $low];
            }
        }

        return ['low' => null, 'high' => null];
    }

    /**
     * A search option in the shape the Call Panel reads, with the price of its first package or the headline one.
     *
     * @param  array<array-key, mixed>  $option
     * @param  array{low: int|null, high: int|null}  $price
     * @return array<string, mixed>
     */
    private function suggestion(array $option, array $price, ?int $admin): array
    {
        [$low, $high] = $this->packagePrice($option);
        $times = is_array($option['proposed_times'] ?? null) ? $option['proposed_times'] : [];
        $first = is_array($times[0] ?? null) ? $times[0] : [];

        return [
            'id' => $option['listing_id'] ?? null, 'company_id' => $option['company_id'] ?? null, 'listing_id' => $option['listing_id'] ?? null,
            'name' => $option['company_name'] ?? $option['name'] ?? 'Contractor', 'avatar' => $option['logo_url'] ?? null,
            'distance_km' => isset($option['distance_km']) ? Typed::float($option['distance_km']) : null, 'rating' => isset($option['rating']) ? Typed::float($option['rating']) : null,
            'price_low' => $low ?? $price['low'], 'price_high' => $high ?? $price['high'], 'next_available' => $first['start'] ?? null,
            'is_hometown_fallback' => ($option['is_admin_fallback'] ?? false) === true || ($admin !== null && Typed::int($option['company_id'] ?? null) === $admin),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $option
     * @return array{0: int|null, 1: int|null} the first package's prices, null when missing or zero
     */
    private function packagePrice(array $option): array
    {
        $packages = is_array($option['packages'] ?? null) ? $option['packages'] : [];
        $first = is_array($packages[0] ?? null) ? $packages[0] : [];
        $round = static fn (mixed $value): ?int => is_numeric($value) && (int) round((float) $value) > 0 ? (int) round((float) $value) : null;

        return [$round($first['price_min'] ?? null), $round($first['price_max'] ?? null)];
    }

    private function id(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /** @return list<string> the words of four letters or more, to match the trades' tags */
    private function tags(string $said): array
    {
        $words = preg_split('/[\s,;.!?]+/u', strtolower($said));
        $words = $words === false ? [] : $words;

        return array_values(array_slice(array_unique(array_filter($words, static fn (string $word): bool => strlen($word) >= 4)), 0, 10));
    }
}
