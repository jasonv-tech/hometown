<?php

declare(strict_types=1);

namespace App\Mail\Crm;

use App\Models\CrmTask;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Lead;
use App\Support\EmailDate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class TaskReminderMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly CrmTask $task,
    ) {}

    public function envelope(): Envelope
    {
        $dueDate = $this->task->due_at !== null ? EmailDate::day($this->task->due_at) : null;

        return new Envelope(
            subject: ($dueDate ?? '') !== '' ? "Reminder: {$this->task->title}, due {$dueDate}" : "Reminder: {$this->task->title}",
        );
    }

    public function content(): Content
    {
        $subject = $this->task->subject;
        $relatedName = match (true) {
            $subject instanceof Customer => $subject->full_name,
            $subject instanceof Lead => $subject->full_name,
            $subject instanceof Deal => $subject->title ?? "Deal #{$subject->id}",
            default => null,
        };

        return new Content(
            view: 'emails.crm.task-reminder',
            with: [
                'task' => $this->task,
                'assigneeName' => $this->task->assignee->first_name ?? 'there',
                'taskTitle' => $this->task->title,
                'dueAt' => $this->task->due_at,
                'priority' => $this->task->priority->value ?? 'normal',
                'relatedName' => $relatedName,
                'isOverdue' => $this->task->isOverdue(),
                'viewUrl' => url('/portal/contractor/tasks'),
            ],
        );
    }
}
