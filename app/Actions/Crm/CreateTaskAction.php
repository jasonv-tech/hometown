<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Models\CrmTask;

final readonly class CreateTaskAction
{
    public function __construct(
        private RecordActivityAction $recordActivityAction,
    ) {}

    /** @param  array<string, mixed>  $data */
    public function execute(array $data): CrmTask
    {
        $task = new CrmTask;
        $task->fill($data)->save();

        $this->recordActivityAction->execute(
            kind: 'task.created',
            subject: $task->subject,
            companyId: $task->company_id,
            actorUserId: $task->creator_user_id,
            actorType: 'user',
            summary: "Task created: {$task->title}",
            payload: ['task_id' => $task->id],
        );

        return $task;
    }
}
