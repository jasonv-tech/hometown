<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Community;

use App\Contracts\Ai\ConversationAssistantContract;
use App\Models\ChatThread;
use Override;

/**
 * The open edition's assistant: it answers, and does nothing else. It books nothing, texts no one and never
 * says a visit is confirmed; the pro reads the thread and replies.
 */
final class CommunityAssistant implements ConversationAssistantContract
{
    private const array REPLY = [
        'en' => 'Thanks for your message. The pro will read it and reply here soon.',
        'es' => 'Gracias por tu mensaje. El profesional lo leerá y te responderá aquí pronto.',
    ];

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    #[Override]
    public function handle(ChatThread $thread, array $input, string $language = 'en'): array
    {
        return ['action' => 'reply', 'response' => self::REPLY[str_starts_with($language, 'es') ? 'es' : 'en'], 'metadata' => ['assistant' => 'community']];
    }

    #[Override]
    public function guestThreadReadyToBook(ChatThread $thread): void {}

    #[Override]
    public function rememberLater(ChatThread $thread): void {}
}
