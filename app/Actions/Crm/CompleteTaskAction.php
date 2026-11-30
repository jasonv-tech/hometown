<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Models\CrmTask;

final readonly class CompleteTaskAction
{
    public function __construct(
        private RecordActivityAction $recordActivityAction,
    ) {}

    public function execute(CrmTask $task, ?int $actorUserId = null): CrmTask
    {
        $task->update(['completed_at' => now()]);
        $task->refresh();

        $this->recordActivityAction->execute(
            kind: 'task.completed',
            subject: $task->subject,
            companyId: $task->company_id,
            actorUserId: $actorUserId,
            actorType: 'user',
            summary: "Task completed: {$task->title}",
            payload: ['task_id' => $task->id],
        );

        return $task;
    }
}
