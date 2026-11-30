<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Ai\ConversationAssistantContract;
use App\Models\ChatThread;
use Override;

/** The open edition's ConversationAssistantContract: answers as if no assistant were configured. */
final class NullConversationAssistant implements ConversationAssistantContract
{
    /** @param array<string, mixed> $input @return array<string, mixed> */
    #[Override]
    public function handle(ChatThread $thread, array $input, string $language = 'en'): array
    {
        return ['action' => 'none', 'error' => 'assistant_not_configured'];
    }

    #[Override]
    public function guestThreadReadyToBook(ChatThread $thread): void {}

    #[Override]
    public function rememberLater(ChatThread $thread): void {}
}
