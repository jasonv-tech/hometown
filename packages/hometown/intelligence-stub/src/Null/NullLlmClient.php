<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Services\LlmClientContract;
use App\Models\ChatThread;
use App\Models\User;
use Override;

/** The open edition's LlmClientContract: answers as if no assistant were configured. */
final class NullLlmClient implements LlmClientContract
{
    /** @param array<array-key, mixed> $messages @return array<string, mixed> */
    #[Override]
    public function chat(array $messages, ?User $user = null, string $language = 'en', ?ChatThread $thread = null): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    #[Override]
    public function generatePricingOnly(string $zipcode, string $serviceType, string $description): array
    {
        return [];
    }
}
