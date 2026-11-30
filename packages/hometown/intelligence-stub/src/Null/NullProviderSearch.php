<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Services\ProviderSearchServiceContract;
use Override;

/** The open edition has no marketplace: nobody is found for a customer outside the pro's own link. */
final class NullProviderSearch implements ProviderSearchServiceContract
{
    /**
     * @param  array<int, string>  $possibleTags
     * @param  array<string, mixed>  $aiGenerated
     * @return array{options: list<array<string, mixed>>, best: array<string, mixed>|null}
     */
    #[Override]
    public function search(string $serviceType, ?string $zipcode = null, array $possibleTags = [], ?string $preferredName = null, array $aiGenerated = []): array
    {
        return ['options' => [], 'best' => null];
    }

    /** @return array<string, mixed> */
    #[Override]
    public function searchEarly(string $serviceHint, string $zipcode): array
    {
        return [];
    }
}
