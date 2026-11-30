<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Ai\PublicChatContract;
use Override;

/** The open edition's PublicChatContract: answers as if no assistant were configured. */
final class NullPublicChat implements PublicChatContract
{
    /** @param list<mixed> $imageFiles @return array<string, mixed> */
    #[Override]
    public function chat(string $message, string $sessionId, array $imageFiles = []): array
    {
        return ['error' => 'assistant_not_configured'];
    }
}
