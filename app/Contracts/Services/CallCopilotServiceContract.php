<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Data\Calls\CallSnapshot;
use App\Models\User;

interface CallCopilotServiceContract
{
    /**
     * Return 1-3 short scripts the rep can read to the customer, based on
     * the current call state.
     *
     * @return array<int, array{id: string, label: string, text: string}>
     */
    public function suggestScripts(CallSnapshot $snapshot): array;

    /**
     * Return handling tips for common objections ("too expensive", etc.).
     *
     * @return array<int, array{id: string, label: string, response: string}>
     */
    public function suggestObjections(CallSnapshot $snapshot): array;

    /**
     * Free-form assistant: rep asks anything, it returns a single short answer.
     * The rep user is required so the LLM can personalize and attribute costs.
     */
    public function askFreeform(CallSnapshot $snapshot, string $question, User $rep): string;
}
