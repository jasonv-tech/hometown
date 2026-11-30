<?php

declare(strict_types=1);

namespace App\Contracts\Services;

interface AiIntentExtractorContract
{
    /**
     * @return array{size: 'small'|'medium'|'large', reasons: string[], estimate_required: bool}
     */
    public function classifyScope(string $description, ?string $serviceType = null, ?string $zipcode = null): array;
}
