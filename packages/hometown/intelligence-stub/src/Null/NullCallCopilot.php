<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Services\CallCopilotServiceContract;
use App\Data\Calls\CallSnapshot;
use App\Models\User;
use Override;

/** The open edition's CallCopilotServiceContract: answers as if no assistant were configured. */
final class NullCallCopilot implements CallCopilotServiceContract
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

    #[Override]
    public function askFreeform(CallSnapshot $snapshot, string $question, User $rep): string
    {
        return '';
    }
}
