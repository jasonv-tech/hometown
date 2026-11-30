<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Contracts\Messaging\UnreadReminderContract;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\Notification;
use App\Support\ChatText;
use App\Support\Phone;
use App\Support\Timezone;
use Illuminate\Support\Facades\Log;
use Throwable;

/** What the pro hears about a text on their line: a push, and the bell and an email when nobody answers it for them. */
final readonly class ProTextAlerts
{
    public function __construct(private UnreadReminderContract $reminders) {}

    /** @param list<string> $imageUrls */
    public function textArrived(ChatThread $thread, ChatMessage $message, string $from, string $text, array $imageUrls, bool $homieAnswers): void
    {
        $who = $this->whoTexted($thread, $from);
        $preview = $text !== '' ? $text : ($imageUrls !== [] ? '📷 Photo' : '[message]');
        $this->pushThePro($thread, $homieAnswers ? "New text from {$who}" : "Reply from {$who}", mb_substr($preview, 0, 120));
        if (! $homieAnswers) {
            $this->leaveForThePro($thread, $message, null, false);
        }
    }

    /** A STOP: pushed now, and on the bell, with its email now when a job is ahead so the pro calls about it. */
    public function textsTurnedOff(ChatThread $thread, ChatMessage $message, string $from, string $body, ?Appointment $jobAhead): void
    {
        $who = $this->whoTexted($thread, $from);
        $note = "{$who} replied “".trim($body).'”, so texts to them are off.'.$this->callAbout($jobAhead);
        $this->pushThePro($thread, "{$who} turned off texts", $note);
        $this->leaveForThePro($thread, $message, $note, $jobAhead instanceof Appointment);
    }

    /** The name the pro knows them by, or the number they texted from. */
    public function whoTexted(ChatThread $thread, string $phone): string
    {
        $customer = Customer::query()->find($thread->metaId('sms_customer_id'));
        $name = trim(($customer->first_name ?? '').' '.($customer->last_name ?? ''));

        return $name !== '' ? $name : (Phone::readable($phone) ?? $phone);
    }

    private function pushThePro(ChatThread $thread, string $title, string $body): void
    {
        $proId = $thread->metaId('sms_contractor_user_id');
        if ($proId === 0) {
            return;
        }

        // Resolved here, inside the try: a push that cannot even start never stops the text from being filed.
        try {
            resolve(PushNotifier::class)->sendToUser($proId, $title, $body, ['type' => 'sms', 'thread_id' => (string) $thread->id]);
        } catch (Throwable $throwable) {
            Log::warning('[SmsConversation] push to the pro failed: '.$throwable->getMessage(), ['thread_id' => $thread->id]);
        }
    }

    private function leaveForThePro(ChatThread $thread, ChatMessage $message, ?string $note, bool $emailNow): void
    {
        $proId = $thread->metaId('sms_contractor_user_id');
        if ($proId === 0) {
            return;
        }

        try {
            $row = Notification::query()->create([
                'sender_id' => null, 'receiver_id' => $proId, 'notifiable_type' => 'chat_message', 'notifiable_id' => $message->id,
                'type' => 'chat_message_received', 'event' => $note === null ? null : 'texts_off',
                'message' => $note ?? ChatText::preview((string) $message->content, 240), 'is_read' => false, 'sent_at' => now(),
            ]);
            $this->reminders->remind($row->id, $emailNow);
        } catch (Throwable $throwable) {
            Log::warning('[SmsConversation] bell for the pro failed: '.$throwable->getMessage(), ['thread_id' => $thread->id]);
        }
    }

    /** What the pro is told to do after a STOP: call about the job ahead, or about any job. */
    private function callAbout(?Appointment $job): string
    {
        if (! $job instanceof Appointment) {
            return ' Call them if you need to reach them about a job.';
        }

        $title = $job->display_service_title !== null && $job->display_service_title !== '' ? $job->display_service_title.' job' : 'job';
        $when = $job->scheduled_at === null ? '' : ' on '.$job->scheduled_at->copy()->setTimezone(Timezone::BUSINESS)->format('D, M j');

        return " If it’s about their {$title}{$when}, call them.";
    }
}
