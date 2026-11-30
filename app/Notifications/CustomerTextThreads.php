<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\AppPhoneSetting;
use App\Models\ChatThread;
use App\Models\SmsOptOut;
use App\Support\TextLine;
use App\Support\Typed;
use Illuminate\Support\Collection;

/**
 * The text conversation behind a job filed under the pro: the one the customer booked in, or the one they already have
 * with the pro's line. None for the pro texting their own line.
 */
final class CustomerTextThreads
{
    /**
     * Where a notice to the customer goes by text: none for a number that turned texts off. The text about a hand-over
     * goes out in the conversation the job left, which the hand-over let go of.
     */
    public static function for(Appointment $appointment, ?string $type = null): ?ChatThread
    {
        if (! $appointment->isFiledUnderThePro()) {
            return null;
        }

        if ($type === AppointmentNotifier::TYPE_PRO_CHANGED) {
            $left = ChatThread::query()->find(Typed::int($appointment->getMeta(Appointment::META_HANDED_OVER_TEXTS)));

            return $left instanceof ChatThread && ! $left->textsOptedOut() ? $left : null;
        }

        $conversation = self::of([$appointment])[$appointment->id] ?? null;

        return $conversation !== null && ! $conversation['texts_off'] ? $conversation['thread'] : null;
    }

    /**
     * Each job's conversation and whether its number turned texts off, by appointment id.
     *
     * @param  iterable<int, Appointment>  $jobs
     * @return array<int, array{thread: ChatThread, texts_off: bool}|null>
     */
    public static function of(iterable $jobs): array
    {
        $jobs = collect($jobs)->values();
        if ($jobs->isEmpty()) {
            return [];
        }

        $booked = ChatThread::query()->with('metas')->where('origin_type', 'sms')->whereIn('appointment_id', $jobs->pluck('id'))
            ->orderByDesc('id')->get()->unique('appointment_id')->keyBy('appointment_id');
        $sessions = self::sessions($jobs->reject(static fn (Appointment $job): bool => $booked->has($job->id))->values());
        $bySession = ChatThread::query()->with('metas')->where('origin_type', 'sms')->whereIn('session_id', array_values($sessions))->get()->keyBy('session_id');

        $found = [];
        foreach ($jobs as $job) {
            $thread = $booked->get($job->id) ?? $bySession->get($sessions[$job->id] ?? '');
            $found[$job->id] = $thread instanceof ChatThread && Typed::filled($thread->metas->firstWhere('key', 'sms_is_self')?->value) === null ? $thread : null;
        }

        $textsOff = SmsOptOut::amongThreads(array_filter($found));
        $conversations = [];
        foreach ($found as $jobId => $thread) {
            [$phone, $line] = $thread?->textPair() ?? ['', ''];
            $conversations[$jobId] = $thread instanceof ChatThread && $phone !== '' ? ['thread' => $thread, 'texts_off' => $textsOff->has($phone.'|'.$line)] : null;
        }

        return $conversations;
    }

    /**
     * The conversation key each job's customer would have with its pro's line.
     *
     * @param  Collection<int, Appointment>  $jobs
     * @return array<int, string>
     */
    private static function sessions(Collection $jobs): array
    {
        $owners = $jobs->map(static fn (Appointment $job): ?int => $job->company?->owner_id)->filter()->unique()->values();
        $lines = AppPhoneSetting::query()->whereIn('user_id', $owners)->where('status', 'active')->pluck('telnyx_number', 'user_id');

        $sessions = [];
        foreach ($jobs as $job) {
            $phone = Typed::filled($job->customer?->phone_e164) ?? Typed::filled($job->contact_phone);
            $line = Typed::filled($lines->get($job->company->owner_id ?? 0));
            if ($phone !== null && $line !== null) {
                $sessions[$job->id] = TextLine::sessionKey(TextLine::e164($phone), TextLine::e164($line));
            }
        }

        return $sessions;
    }
}
