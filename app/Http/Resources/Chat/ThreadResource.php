<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Models\Appointment;
use App\Models\ChatAttachment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * One conversation as the app opens it: who it is with, the job it is about, and every message with its photos. The
 * business side reads its private lines with Homie; the customer never does, whichever screen asks.
 */
final class ThreadResource
{
    /** @return array{thread: array<string, mixed>, messages: list<array<string, mixed>>, is_ai_chat: mixed} */
    public static function of(ChatThread $thread, int $readerId): array
    {
        $job = $thread->getRelationValue('appointment');
        $job = $job instanceof Appointment ? $job : null;
        // A chat with Homie and no job yet is the reader's own.
        $clientId = $job->user_id ?? ($thread->is_ai_chat ? $readerId : null);
        $data = [
            'id' => $thread->id,
            'is_ai_chat' => $thread->is_ai_chat,
            'is_ai_active' => (bool) $thread->is_ai_active,
            'is_ai_generating' => (bool) $thread->is_ai_generating,
            'appointment_id' => $thread->appointment_id,
            'origin_type' => $thread->origin_type,
            'origin_id' => $thread->origin_id,
            'client_id' => $clientId,
            'provider' => self::provider($thread, $job, $readerId, $clientId),
            'participants' => array_map(InboxThreadResource::person(...), InboxThreadResource::participants($thread)),
        ];
        if ($job instanceof Appointment) {
            $company = self::companyOf($job);
            $data['appointment'] = ['id' => $job->id, 'status' => $job->status, 'scheduled_at' => $job->scheduled_at, 'provider_name' => $company?->name, 'provider_avatar' => $company?->logo_url];
        }

        return ['thread' => $data, 'messages' => self::messages($thread, $readerId), 'is_ai_chat' => $thread->is_ai_chat];
    }

    /** @return array<string, mixed> */
    public static function attachment(ChatAttachment $attachment): array
    {
        return [
            'id' => $attachment->id, 'url' => $attachment->url, 'thumbnail_url' => $attachment->thumbnail_url, 'original_name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type, 'width' => $attachment->width, 'height' => $attachment->height,
        ];
    }

    /**
     * The business behind the job; in a direct message, the other person; in a pro's chat with no company, whoever is not the client.
     *
     * @return array<string, mixed>|null
     */
    private static function provider(ChatThread $thread, ?Appointment $job, int $readerId, ?int $clientId): ?array
    {
        $company = $job instanceof Appointment ? self::companyOf($job) : null;
        if ($company instanceof Company) {
            $owner = $company->getRelationValue('owner');
            $owner = $owner instanceof User ? $owner : null;

            return [
                'id' => $owner?->id, 'first_name' => $owner?->first_name, 'last_name' => $owner?->last_name,
                'profile_picture' => $owner->profile_picture ?? $company->logo_url,
                'name' => $company->name ?? trim(($owner->first_name ?? '').' '.($owner->last_name ?? '')),
                'company_name' => $company->name, 'company_logo' => $company->logo_url,
            ];
        }

        $other = match (true) {
            $thread->origin_type === 'dm' => $readerId,
            ! $thread->is_ai_chat && $clientId !== null => $clientId,
            default => null,
        };

        return $other === null ? null : self::personOtherThan($thread, $other);
    }

    /** @return array<string, mixed>|null */
    private static function personOtherThan(ChatThread $thread, int $userId): ?array
    {
        foreach (InboxThreadResource::participants($thread) as $user) {
            if ($user instanceof User && $user->id !== $userId) {
                return [...InboxThreadResource::person($user), 'company_name' => null, 'company_logo' => null];
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private static function messages(ChatThread $thread, int $readerId): array
    {
        $seesInternal = $thread->origin_type === 'sms' && $thread->metaText('sms_contractor_user_id') === (string) $readerId;
        $rows = [];
        foreach (ChatMessage::query()->where('thread_id', $thread->id)->with('attachments')->unless($seesInternal, static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->customerVisible())->orderBy('id')->get() as $message) {
            $rows[] = [
                'id' => $message->id, 'thread_id' => $message->thread_id, 'user_id' => $message->user_id, 'role' => $message->role, 'content' => $message->content,
                // Which lines the customer read and which only Homie did: the reassurance the private channel exists to give.
                'is_internal' => (bool) $message->is_internal,
                'metadata' => $message->metadata, 'created_at' => $message->created_at,
                'attachments' => [...self::uploads($message), ...self::textedPhotos($message->metadata)],
            ];
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> photos uploaded in the app */
    private static function uploads(ChatMessage $message): array
    {
        $uploads = [];
        foreach ($message->attachments as $attachment) {
            if ($attachment instanceof ChatAttachment) {
                $uploads[] = self::attachment($attachment);
            }
        }

        return $uploads;
    }

    /** @return list<array<string, mixed>> photos texted over MMS, kept in the message metadata, drawn like uploads */
    private static function textedPhotos(mixed $metadata): array
    {
        $meta = is_string($metadata) ? json_decode($metadata, true) : $metadata;
        $urls = is_array($meta) && is_array($meta['image_urls'] ?? null) ? $meta['image_urls'] : [];
        $photos = [];
        foreach ($urls as $url) {
            $photos[] = ['id' => null, 'url' => $url, 'thumbnail_url' => $url, 'original_name' => null, 'mime_type' => 'image/jpeg', 'width' => null, 'height' => null];
        }

        return $photos;
    }

    private static function companyOf(Appointment $job): ?Company
    {
        $company = $job->getRelationValue('company');

        return $company instanceof Company ? $company : null;
    }
}
