<?php

declare(strict_types=1);

namespace Tests\Feature\Web\Concerns;

use App\Mail\ChatMessageUnreadMail;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Support\EmailDate;

/** Text conversations on the line of the pro, and what the pro hears about them. */
trait TalksByText
{
    /** The email names the job and the number, and links the job, not the conversation. */
    private function assertTheEmailSaysTextsAreOff(ChatMessage $kept, Appointment $job): void
    {
        $mail = new ChatMessageUnreadMail($this->pro, null, $kept);
        $this->assertSame('Jane Porter turned off texts from your line', $mail->envelope()->subject);
        // Its own email, not an unread message's: the job still on the schedule, the number, and the job to open.
        $html = $this->asRead($mail->render());
        $this->assertStringContainsString('Their Gate repair job on '.EmailDate::day($job->scheduled_at).' is still on your schedule, and its reminders won’t reach them by text. Call them about it.', $html);
        $this->assertStringContainsString('(601) 555-0147', $html);
        $this->assertStringContainsString('/portal/contractor/projects/'.$job->id, $html);
        $this->assertStringContainsString('Open the job', $html);
        $this->assertStringNotContainsString('Open the conversation to reply', $html);
        $this->assertStringNotContainsString('Preview', $html);
    }

    private function textConversation(string $from, ?int $customerId, bool $homie = true): ChatThread
    {
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'is_ai_active' => $homie, 'session_id' => "sms:{$from}|+16015550100"]);
        $thread->setMeta('sms_contractor_user_id', (string) $this->pro->id);
        $thread->setMeta('sms_customer_phone', $from);
        $thread->setMeta('sms_business_number', '+16015550100');
        if (($customerId ?? 0) !== 0) {
            $thread->setMeta('sms_customer_id', (string) $customerId);
        }

        return $thread;
    }

    private function said(ChatThread $thread, string $role, string $content, string $ago = 'now', ?int $userId = null): ChatMessage
    {
        $message = ChatMessage::create(['thread_id' => $thread->id, 'role' => $role, 'content' => $content, 'user_id' => $userId]);
        $message->forceFill(['created_at' => $ago === 'now' ? now() : now()->modify("-{$ago}")])->save();

        return $message;
    }

    private function texted(string $word): void
    {
        $this->postJson('/api/webhooks/telnyx', ['data' => [
            'event_type' => 'message.received',
            'payload' => ['id' => 'in_'.$word, 'from' => ['phone_number' => '+16015550147'], 'to' => [['phone_number' => '+16015550100']], 'text' => $word],
        ]])->assertOk();
    }
}
