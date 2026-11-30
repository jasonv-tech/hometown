<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * A conversation this person may open on the web: one they take part in that is an assistant chat, a job they booked, or,
 * in the pro's profile, a job of their business. A client never sees the business side, even of their own company's jobs.
 */
final readonly class FindPortalChatAction
{
    public function execute(User $user, int $chatId): ChatThread
    {
        $companyId = $user->active_profile === 'contractor' ? $user->company?->id : null;

        return ChatThread::query()->whereKey($chatId)
            ->whereHas('participants', static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->where('user_id', $user->id))
            ->where(static function (Builder $query) use ($user, $companyId): void {
                $query->where('is_ai_chat', true)->orWhereHas('appointment', static fn (Builder $job): \Illuminate\Contracts\Database\Query\Builder => $job->where('user_id', $user->id));
                if ($companyId !== null) {
                    $query->orWhereHas('appointment', static fn (Builder $job): \Illuminate\Contracts\Database\Query\Builder => $job->where('company_id', $companyId));
                }
            })
            ->with('appointment')
            ->firstOrFail();
    }
}
