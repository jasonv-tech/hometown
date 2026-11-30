<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Services\AiRankingServiceContract;
use Override;

/** The open edition's AiRankingServiceContract: answers as if no assistant were configured. */
final class NullRanking implements AiRankingServiceContract
{
    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array<string, mixed>>
     */
    #[Override]
    public function rank(array $candidates, string $serviceType, string $zipcode): array
    {
        return $candidates;
    }
}
