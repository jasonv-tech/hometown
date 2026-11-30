<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Services\AiScriptServiceContract;
use App\Data\Calls\CallSnapshot;
use Override;

/** The open edition's AiScriptServiceContract: answers as if no assistant were configured. */
final class NullAiScript implements AiScriptServiceContract
{
    /** @return list<array{id: string, label: string, text: string}> */
    #[Override]
    public function suggestScripts(CallSnapshot $snapshot): array
    {
        return [];
    }

    /** @return list<array{id: string, label: string, response: string}> */
    #[Override]
    public function suggestObjections(CallSnapshot $snapshot): array
    {
        return [];
    }
}
