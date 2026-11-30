<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Actions\Messaging\RecordProTextAction;
use App\Actions\Messaging\RelayOutboundTextAction;
use App\Jobs\GenerateAiReply;
use App\Models\ChatAttachment;
use App\Models\ChatMessage;
use App\Models\ChatRead;
use App\Models\ChatThread;
use App\Models\User;
use App\Services\ChatImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A message written in the app. On a text conversation the pro's reply goes out over SMS and hands the conversation over
 * from Homie; a private line to Homie stays on the business side and Homie answers it there. In a chat with Homie, Homie answers.
 */
final readonly class SendChatMessageAction
{
    public function __construct(
        private RecordProTextAction $recordProTextAction,
        private RelayOutboundTextAction $relayOutboundTextAction,
        private ChatImageService $images, ) {}

    /**
     * @param  array{message: string|null, from_homie: bool, internal: bool, language: string}  $input
     * @param  list<UploadedFile>  $photos
     * @return array{0: ChatMessage, 1: list<ChatAttachment>}
     */
    public function execute(ChatThread $thread, User $sender, array $input, array $photos): array
    {
        $content = $input['message'] ?? '';
        $fromHomie = $input['from_homie'];
        // On a text conversation the person writing here is the pro: the customer writes in over SMS, never here.
        $proOnSms = $thread->origin_type === 'sms' && ! $fromHomie;
        $message = ChatMessage::query()->create([
            'thread_id' => $thread->id,
            'user_id' => $fromHomie ? null : $sender->id,
            'role' => match (true) {
                $fromHomie => 'assistant',
                $proOnSms => 'contractor',
                default => 'user',
            },
            'content' => $content === '' && $photos !== [] ? '[Image]' : $content,
            // Only the pro who owns the line may write to Homie in private: a customer could hide a line from the person it is for.
            'is_internal' => $input['internal'] && $proOnSms,
            'metadata' => ['has_attachments' => $photos !== []],
        ]);
        $attachments = $photos === [] ? [] : $this->stored($message, $photos, $sender);
        ChatRead::query()->updateOrCreate(['thread_id' => $thread->id, 'user_id' => $sender->id], ['read_at' => now()]);
        $this->deliver($thread, $message, $attachments, $input['language'], $fromHomie);

        return [$message, $attachments];
    }

    /** @param list<ChatAttachment> $attachments */
    private function deliver(ChatThread $thread, ChatMessage $message, array $attachments, string $language, bool $fromHomie): void
    {
        if ($message->is_internal) {
            dispatch(new GenerateAiReply($thread->id, $message->toArray(), $language))->onQueue('ai');

            return;
        }

        if ($thread->origin_type === 'sms' && ! $fromHomie) {
            $this->recordProTextAction->execute($thread, $message);
            $this->relay($thread, $message, $attachments);

            return;
        }

        if ($thread->is_ai_chat && ! $fromHomie && ($thread->is_ai_active ?? true)) {
            dispatch(new GenerateAiReply($thread->id, $message->toArray(), $language))->onQueue('ai');
        }
    }

    /** @param list<ChatAttachment> $attachments the uploaded photos go out as MMS, so the customer gets the photo and not "[Image]" */
    private function relay(ChatThread $thread, ChatMessage $message, array $attachments): void
    {
        $media = array_values(array_filter(array_map(static fn (ChatAttachment $attachment): string => $attachment->url, $attachments), static fn (string $url): bool => $url !== ''));
        try {
            $this->relayOutboundTextAction->execute($thread, is_string($message->content) ? $message->content : '', $media);
        } catch (Throwable $throwable) {
            Log::warning('[ChatController] SMS relay (contractor) failed: '.$throwable->getMessage());
        }
    }

    /**
     * @param  list<UploadedFile>  $photos
     * @return list<ChatAttachment>
     */
    private function stored(ChatMessage $message, array $photos, User $sender): array
    {
        return array_values(array_filter($this->images->processImages($message, $photos, $sender), static fn (mixed $stored): bool => $stored instanceof ChatAttachment));
    }
}
