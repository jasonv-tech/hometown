<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Messaging\ListJobsAheadWithAction;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\User;
use App\Support\EmailDate;
use App\Support\Phone;
use App\Support\PlainText;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\HtmlString;

/**
 * A message still unread two hours after it arrived: from a person with an
 * account, from someone who texted the pro's line, or Homie's answer in the
 * customer's own chat.
 */
final class ChatMessageUnreadMail extends QueuedMail
{
    public function __construct(
        public readonly User $receiver,
        public readonly ?User $sender,
        public readonly ChatMessage $message,
        /** Unread messages in the conversation, this one the latest. */
        public readonly int $unread = 1,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine());
    }

    public function content(): Content
    {
        $thread = $this->message->thread;
        $threadUrl = $thread !== null
            ? $thread->linkFor($this->receiver)
            : url('/portal');

        if ($thread !== null && $this->turnedTextsOff()) {
            return $this->textsOff($thread, $threadUrl);
        }

        return new Content(
            view: 'emails.chat.unread-reminder',
            with: [
                'receiverName' => $this->receiver->first_name ?? 'there',
                'title' => $this->subjectLine(),
                'who' => $this->who(),
                'lead' => $this->lead($thread),
                'preview' => mb_substr(PlainText::fromMarkdown((string) $this->message->content), 0, 280),
                'threadUrl' => $threadUrl,
            ],
        );
    }

    /**
     * A STOP is not a message to answer: nothing can be sent to them now. Its
     * email says which job is still on the schedule, gives the number to call,
     * and opens the job.
     */
    private function textsOff(ChatThread $thread, string $threadUrl): Content
    {
        // An unknown number comes back empty, and an empty number would match a job saved without one.
        $phone = $thread->textPair()[0];
        $job = $phone !== '' ? resolve(ListJobsAheadWithAction::class)->execute($thread, $phone)->first() : null;
        $who = '<strong>'.e($this->who()).'</strong>';
        $when = $this->message->created_at !== null ? ' on '.EmailDate::at($this->message->created_at) : '';
        $word = e(trim((string) $this->message->content));

        return new Content(
            view: 'emails.chat.texts-off',
            with: [
                'receiverName' => $this->receiver->first_name ?? 'there',
                'title' => $this->subjectLine(),
                'who' => $this->who(),
                'lead' => new HtmlString("{$who} replied “{$word}” to your line{$when}, so texts to them are off."),
                'about' => $job !== null
                    ? 'Their '.(($job->display_service_title ?? '') !== '' ? $job->display_service_title.' job' : 'job').($job->scheduled_at !== null ? ' on '.EmailDate::day($job->scheduled_at) : '')
                        .' is still on your schedule, and its reminders won’t reach them by text. Call them about it.'
                    : 'Call them if you need to reach them about a job.',
                'name' => $this->textersName($thread),
                'phone' => Phone::readable($phone),
                'phoneDial' => $phone,
                'job' => $job,
                'ctaLabel' => $job !== null ? 'Open the job' : 'Open the conversation',
                'ctaUrl' => $job !== null ? url('/portal/contractor/projects/'.$job->id) : $threadUrl,
            ],
        );
    }

    private function turnedTextsOff(): bool
    {
        return $this->byText() && ($this->message->metadata['keyword'] ?? null) === 'opt_out';
    }

    private function subjectLine(): string
    {
        return match (true) {
            // A STOP: the subject says what the pro has to do, not only that someone texted.
            // One sentence for the subject and the heading: what to do is in the preheader and the body.
            $this->turnedTextsOff() => "{$this->who()} turned off texts from your line",
            $this->byText() => "{$this->who()} texted your line".($this->unread > 1 ? " {$this->unread} times" : ''),
            ! $this->sender instanceof User => 'Homie answered in your chat',
            default => "{$this->who()} sent you ".($this->unread > 1 ? "{$this->unread} messages" : 'a message'),
        };
    }

    /** One sentence: who wrote, about what, and when. */
    private function lead(?ChatThread $thread): HtmlString
    {
        $when = $this->message->created_at !== null
            ? 'on '.EmailDate::at($this->message->created_at)
            : 'recently';
        $who = '<strong>'.e($this->who()).'</strong>';

        // Several: when the last one came. One: when it came.
        $last = $this->unread > 1 ? ', the last '.$when : ' '.$when;
        $readIt = $this->unread > 1 ? 'You haven’t read them yet.' : 'You haven’t read it yet.';

        if ($this->byText()) {
            return new HtmlString("{$who} texted your line".($this->unread > 1 ? " {$this->unread} times" : '')."{$last}. {$readIt}");
        }

        if (! $this->sender instanceof User) {
            return new HtmlString("Homie answered in your chat {$when}. You haven’t read it yet.");
        }

        $messages = $this->unread > 1 ? "{$this->unread} messages" : 'a message';

        return new HtmlString("{$who} sent you {$messages}".($this->aboutTheJob($thread) ?? $last).". {$readIt}");
    }

    /** About a job: the job and its day, one date in the sentence; null when the thread is not about one. */
    private function aboutTheJob(?ChatThread $thread): ?string
    {
        $appointment = $thread?->appointment;
        if ($appointment === null) {
            return null;
        }

        $title = Typed::filled($appointment->display_service_title);

        return ' about your <strong>'.e($title ?? 'job').'</strong>'.($title !== null ? ' job' : '')
            .($appointment->scheduled_at !== null ? ' on '.e(EmailDate::day($appointment->scheduled_at)) : '');
    }

    private function who(): string
    {
        if ($this->byText()) {
            $thread = $this->message->thread;

            return ($thread !== null ? $this->textersName($thread) ?? Phone::readable($thread->textPair()[0]) : null) ?? 'A customer';
        }

        if (! $this->sender instanceof User) {
            return 'Homie';
        }

        return $this->sender->nameAsSender();
    }

    /** The name the pro saved for whoever texted their line, when they saved one. */
    private function textersName(ChatThread $thread): ?string
    {
        $customer = Customer::query()->find(Typed::int($thread->getMeta('sms_customer_id')));
        $name = trim(($customer->first_name ?? '').' '.($customer->last_name ?? ''));

        return $name !== '' ? $name : null;
    }

    /** A text to the pro's line: nobody on it has an account. */
    private function byText(): bool
    {
        return ! $this->sender instanceof User && $this->message->thread?->origin_type === 'sms';
    }
}
