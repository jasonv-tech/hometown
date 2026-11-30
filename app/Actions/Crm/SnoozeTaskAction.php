<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Models\CrmTask;
use DateTimeInterface;

final readonly class SnoozeTaskAction
{
    public function execute(CrmTask $task, DateTimeInterface $until): CrmTask
    {
        $task->update(['due_at' => $until]);
        $task->refresh();

        return $task;
    }
}
