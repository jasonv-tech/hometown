<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Services\AiIntentExtractorContract;
use Override;

/** The open edition's AiIntentExtractorContract: answers as if no assistant were configured. */
final class NullIntentExtractor implements AiIntentExtractorContract
{
    /** @return array{size: 'small'|'medium'|'large', reasons: list<string>, estimate_required: bool} */
    #[Override]
    public function classifyScope(string $description, ?string $serviceType = null, ?string $zipcode = null): array
    {
        return ['size' => 'small', 'reasons' => [], 'estimate_required' => false];
    }
}
