<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Meta;
use Illuminate\Database\Eloquent\Builder;

/** The conversations a person may act on: the ones they take part in, and on SMS the ones on their business line, which have no participant row. */
final class FindOwnThreadAction
{
    /** @return Builder<ChatThread> */
    public static function query(int $userId): Builder
    {
        $joined = ChatParticipant::query()->select('thread_id')->where('user_id', $userId);

        return ChatThread::query()->where(static fn (Builder $own): \Illuminate\Contracts\Database\Query\Builder => $own->whereIn('id', $joined)
            ->orWhere(static fn (Builder $sms): \Illuminate\Contracts\Database\Query\Builder => $sms->where('origin_type', 'sms')->whereIn('id', self::onTheLineOf($userId))));
    }

    /** @return Builder<Meta> the SMS threads on a pro's business line, by the meta that ties them to the pro */
    public static function onTheLineOf(int $userId): Builder
    {
        return Meta::query()->select('metable_id')->where('metable_type', (new ChatThread)->getMorphClass())
            ->where('key', 'sms_contractor_user_id')->where('value', (string) $userId);
    }

    public function execute(int $threadId, int $userId): ?ChatThread
    {
        return self::query($userId)->whereKey($threadId)->first();
    }
}
