<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

/**
 * What an estimate came to. `priced` carries a quote; `needs_detail` a question the
 * customer can answer; `unsupported` work nobody prices here (or not in this region);
 * `unclear` a message that describes no job; `failed` a model that did not answer.
 */
final readonly class EstimateResult
{
    public const string PRICED = 'priced';

    public const string NEEDS_DETAIL = 'needs_detail';

    public const string UNSUPPORTED = 'unsupported';

    public const string UNCLEAR = 'unclear';

    public const string FAILED = 'failed';

    /**
     * @param  list<Quote>  $extras  the other jobs the customer mentioned, priced alike
     * @param  list<string>  $unpriced  other jobs mentioned that could not be priced
     * @param  array<string, mixed>|null  $scope
     * @param  array<string, mixed>|null  $vision
     */
    public function __construct(
        public string $status,
        public ?Quote $quote = null,
        public array $extras = [],
        public array $unpriced = [],
        public ?string $question = null,
        public ?array $scope = null,
        public ?array $vision = null,
        public int $modelCalls = 0,
        public ?string $declineReason = null,
    ) {}
}
