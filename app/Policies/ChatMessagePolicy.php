<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ChatMessagePolicy
{
    use HandlesAuthorization;

    /**
     * Verify that the user is a participant in the chat thread.
     */
    public function view(User $user, ChatMessage $message): bool
    {
        $thread = $message->thread;
        if (($thread === null)) {
            return false;
        }

        return $thread->participants()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function create(): bool
    {
        return true;
    }
}
