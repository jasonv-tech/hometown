<?php

declare(strict_types=1);

namespace App\Contracts\Ai;

use App\Models\User;

/** The contractor's assistant in the portal: questions, suggestions and the daily summary. */
interface ContractorAssistantContract
{
    /**
     * @param  list<array<string, mixed>>  $conversationHistory
     * @return array<string, mixed>
     */
    public function query(User $user, string $message, array $conversationHistory = []): array;

    /** @return array<array-key, mixed> */
    public function generateSuggestions(User $user): array;

    public function generateDashboardSummary(User $user): ?string;
}
