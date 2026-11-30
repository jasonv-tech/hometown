<?php

declare(strict_types=1);

namespace App\Contracts\Ai;

use App\Models\ChatThread;

/**
 * The assistant that answers a conversation turn: reads the thread, prices, books and replies.
 *
 * @api the open edition implements it too (intelligence-stub)
 */
interface ConversationAssistantContract
{
    /**
     * @param  array<string, mixed>  $input  the message being answered
     * @return array<string, mixed>
     */
    public function handle(ChatThread $thread, array $input, string $language = 'en'): array;

    /** Tells the assistant a guest's thread was migrated with a booking ready to confirm. */
    public function guestThreadReadyToBook(ChatThread $thread): void;

    /** Refreshes what the assistant remembers about this customer, off the reply's path. */
    public function rememberLater(ChatThread $thread): void;
}
