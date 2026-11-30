<?php

declare(strict_types=1);

namespace App\Contracts\Ai;

/** The website chat for visitors without an account. */
interface PublicChatContract
{
    /**
     * @param  list<mixed>  $imageFiles
     * @return array<string, mixed>
     */
    public function chat(string $message, string $sessionId, array $imageFiles = []): array;
}
