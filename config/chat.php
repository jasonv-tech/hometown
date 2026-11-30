<?php

declare(strict_types=1);

return [

    /**
     * Comma-separated list of IPs (or sub-strings to match) that should bypass the "you already have an account" gate
     * on the public guest chat. Useful so developers + the support team can exercise the unauthenticated flow from
     * their office network even after they've logged in before.
     */
    'public_chat_bypass_ips' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('PUBLIC_CHAT_BYPASS_IPS', ''))
    ), static fn (string $v): bool => $v !== '')),

    /*
    | How long a website visitor's message waits for their previous one to be
    | answered, in seconds. One reply at a time per visitor (PublicChatService).
    */
    'public_turn_wait_seconds' => 60,

];
