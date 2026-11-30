<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Notifications\ProTextAlerts;
use App\Support\TextLine;

/** STOP and START stay in the conversation, so the pro sees why texts stopped, and Homie never answers */
final readonly class RecordTextKeywordAction
{
    public function __construct(
        private ListJobsAheadWithAction $listJobsAheadWithAction, private ProTextAlerts $alerts, ) {}

    /**
     * STOP and START stay in the conversation, so the pro sees why texts stopped, and Homie never answers
     * them. After a STOP the pro is told, and each of their jobs still ahead with this number is marked for a call.
     */
    public function execute(string $from, string $to, string $body, bool $optOut): void
    {
        $from = TextLine::e164($from);
        $thread = ChatThread::query()->where('origin_type', 'sms')->where('session_id', TextLine::sessionKey($from, TextLine::e164($to)))->first();
        if ($thread === null || $thread->metaText('sms_is_self') !== '') {
            return;
        }

        $message = ChatMessage::query()->create([
            'thread_id' => $thread->id, 'user_id' => null, 'role' => 'user', 'content' => $body,
            'metadata' => ['channel' => 'sms', 'from' => $from, 'keyword' => $optOut ? 'opt_out' : 'opt_in'],
        ]);
        $jobs = $this->listJobsAheadWithAction->execute($thread, $from);
        if (! $optOut) {
            $jobs->each(static fn (Appointment $job) => $job->deleteMeta('texts_off_at'));

            return;
        }

        $jobs->each(static fn (Appointment $job) => $job->setMeta('texts_off_at', now()->toIso8601String()));
        $this->alerts->textsTurnedOff($thread, $message, $from, $body, $jobs->first());
    }
}
