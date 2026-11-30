<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Data\Calls\CallSnapshot;

interface AiScriptServiceContract
{
    /** @return list<array{id: string, label: string, text: string}> */
    public function suggestScripts(CallSnapshot $snapshot): array;

    /** @return list<array{id: string, label: string, response: string}> */
    public function suggestObjections(CallSnapshot $snapshot): array;
}
