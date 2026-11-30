<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

/**
 * One line of a quote's breakdown: its English text, and the key and parameters another language
 * renders it from. A number parameter is [value, decimals]; negative decimals trim trailing zeros.
 */
final readonly class QuoteStep
{
    /** @param array<string, string|array{0: float, 1: int}> $params */
    public function __construct(
        public string $key,
        public array $params,
        public string $text,
    ) {}

    /** @return array{key: string, params: array<string, string|array{0: float, 1: int}>} */
    public function toArray(): array
    {
        return ['key' => $this->key, 'params' => $this->params];
    }
}
