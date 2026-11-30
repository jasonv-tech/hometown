<?php

declare(strict_types=1);

namespace App\Contracts\Services;

/** @api the open edition implements it too (intelligence-stub) */
interface AiRankingServiceContract
{
    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array<string, mixed>> Sorted candidates with rank_score and rationale
     */
    public function rank(
        array $candidates,
        string $serviceType,
        string $zipcode,
    ): array;
}
