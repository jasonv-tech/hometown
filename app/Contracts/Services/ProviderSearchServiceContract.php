<?php

declare(strict_types=1);

namespace App\Contracts\Services;

/**
 * Searches for contractors matching service type and proximity. Ranks by tags and proximity. Always returns a result
 * (even if no match). The signatures are ProviderSearchService's own: until E1 B6 this contract declared a search() the
 * service never had, and nothing could rely on it.
 *
 * @api the open edition implements it too (intelligence-stub)
 */
interface ProviderSearchServiceContract
{
    /**
     * @param  array<int, string>  $possibleTags
     * @param  array<string, mixed>  $aiGenerated  Listing and price the chat already produced.
     * @return array{options: list<array<string, mixed>>, best: array<string, mixed>|null}
     */
    public function search(
        string $serviceType,
        ?string $zipcode = null,
        array $possibleTags = [],
        ?string $preferredName = null,
        array $aiGenerated = []
    ): array;

    /**
     * The earliest openings for a hint, before the customer has chosen a pro.
     *
     * @return array<string, mixed>
     */
    public function searchEarly(string $serviceHint, string $zipcode): array;
}
