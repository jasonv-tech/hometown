<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\ChatThread;
use App\Models\User;

/**
 * Abstract LLM client for OpenAI/DeepSeek provider switching. Both OpenAI and PublicChat services implement this to
 * allow provider-agnostic chat operations.
 */
interface LlmClientContract
{
    /**
     * Send conversation to LLM and get structured response.
     *
     * @param  array<int, array<string, mixed>>  $messages  Conversation history: role, content and what the thread stored beside it
     * @param  User|null  $user  Context user for system prompt
     * @param  string  $language  ISO 639-1 language code
     * @param  ChatThread|null  $thread  Optional thread for additional context
     * @return array<string, mixed> Structured AI response
     */
    public function chat(array $messages, ?User $user = null, string $language = 'en', ?ChatThread $thread = null): array;

    /**
     * Produce a labor-only pricing quote mirroring the conversational chat's 20% spread rule (lower = base, upper =
     * base × 1.20). Output shape is compatible with ProviderSearchService::search(aiGenerated:...) so callers can
     * forward it without remapping.
     *
     * @return array<string, mixed> Empty array signals "no pricing available"
     */
    public function generatePricingOnly(string $zipcode, string $serviceType, string $description): array;
}
