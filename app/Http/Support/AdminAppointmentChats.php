<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\Appointment;
use App\Models\ChatAttachment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;

/** The two conversations the team sees on an appointment: the dispatch chat with the customer and the one that booked it. */
final class AdminAppointmentChats
{
    private const int MOST_MESSAGES = 500;

    /** The customer and the pro's thread, kept on a job of the admin company, where the team is the pro. */
    public static function dispatchThread(Appointment $appointment): ?ChatThread
    {
        return ChatThread::query()
            ->where('appointment_id', $appointment->id)
            ->where(static fn (QueryBuilder $thread): QueryBuilder => $thread->where('is_ai_chat', false)->orWhereNull('is_ai_chat'))
            ->latest('id')
            ->first();
    }

    /**
     * The dispatch chat, only for a job of the admin company: a real pro's conversation is private.
     *
     * @return array{thread_id: int, is_guest: bool, messages: list<array<string, mixed>>}|null
     */
    public static function dispatch(Appointment $appointment): ?array
    {
        $thread = $appointment->company?->is_admin === true ? self::dispatchThread($appointment) : null;
        if (! $thread instanceof ChatThread) {
            return null;
        }

        $messages = ChatMessage::query()->where('thread_id', $thread->id)->oldest()->limit(self::MOST_MESSAGES)
            ->get(['id', 'thread_id', 'user_id', 'role', 'content', 'created_at']);

        return ['thread_id' => $thread->id, 'is_guest' => $thread->is_guest === true, 'messages' => array_values($messages->map(self::message(...))->all())];
    }

    /**
     * The conversation with Homie that booked the job, with the images the customer sent, as the customer read it.
     * Homie stamps it with the job when it books, and a hand-over keeps it. More in
     * docs/internal/audit/AdminAppointmentChats.md.
     *
     * @return array<string, mixed>|null
     */
    public static function booking(Appointment $appointment): ?array
    {
        $thread = $appointment->bookingThread();
        $linked = $thread instanceof ChatThread;
        $thread ??= self::lastChatBefore($appointment);
        if (! $thread instanceof ChatThread) {
            return null;
        }

        $messages = ChatMessage::query()
            ->where('thread_id', $thread->id)
            ->where('role', '!=', 'system')
            ->with(['attachments:id,message_id,path,disk,thumbnail_path,access_token,token_expires_at,mime_type,size,original_name,width,height'])
            ->oldest()
            ->limit(self::MOST_MESSAGES)
            ->get(['id', 'thread_id', 'user_id', 'role', 'content', 'created_at']);

        return [
            'thread_id' => $thread->id,
            'linked' => $linked,
            'is_guest' => $thread->is_guest === true,
            'messages' => array_values($messages->map(static fn (ChatMessage $message): array => [
                ...self::message($message),
                'attachments' => array_values($message->attachments->map(self::image(...))->all()),
            ])->all()),
            'attachments_total' => $messages->sum(static fn (ChatMessage $message): int => $message->attachments->count()),
        ];
    }

    private static function lastChatBefore(Appointment $appointment): ?ChatThread
    {
        $customerId = $appointment->user_id;
        if ($appointment->created_by_ai !== true || $customerId === null || $appointment->isFiledUnderThePro()) {
            return null;
        }

        return ChatThread::query()
            ->where('is_ai_chat', true)
            ->whereHas('participants', static fn (QueryBuilder $participant): QueryBuilder => $participant->where('user_id', $customerId))
            ->where('created_at', '<=', $appointment->created_at)
            // Not one Homie stamped with another job: that conversation booked that one.
            ->where(static fn (QueryBuilder $thread): QueryBuilder => $thread->whereNull('appointment_id')->orWhere('appointment_id', $appointment->id))
            ->latest('id')
            ->first();
    }

    /** @return array{id: int, role: string, user_id: int|null, content: string, created_at: string|null} */
    private static function message(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'user_id' => $message->user_id,
            'content' => $message->content,
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }

    /**
     * A token-signed address for both the public and the s3 disk: the raw storage key never leaves the server.
     *
     * @return array<string, mixed>
     */
    private static function image(ChatAttachment $attachment): array
    {
        $base = "/portal/chat/attachment/{$attachment->access_token}/";
        $thumbnail = $attachment->thumbnail_path;

        return [
            'id' => $attachment->id,
            'mime_type' => $attachment->mime_type,
            'size' => $attachment->size,
            'original_name' => $attachment->original_name,
            'width' => $attachment->width,
            'height' => $attachment->height,
            'url' => url($base.basename($attachment->path)),
            'thumbnail_url' => $thumbnail !== null && $thumbnail !== '' ? url($base.basename($thumbnail)) : null,
        ];
    }
}
