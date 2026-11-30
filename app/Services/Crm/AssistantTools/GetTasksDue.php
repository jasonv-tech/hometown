<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\CrmTask;
use App\Support\Typed;
use Override;

class GetTasksDue extends AssistantTool
{
    #[Override]
    public function __invoke(int $companyId, array $params): array
    {
        $filter = $params['filter'] ?? 'today';
        $limit = self::limit($params);

        $query = CrmTask::where('company_id', $companyId)
            ->whereNull('completed_at');

        match ($filter) {
            'overdue' => $query->where('due_at', '<', now()),
            'today' => $query->where('due_at', '<=', now()->endOfDay()),
            'this_week' => $query->where('due_at', '<=', now()->endOfWeek()),
            default => null,
        };

        $tasks = $query->orderBy('due_at')->limit(Typed::int($limit))->get();

        $overdueCount = CrmTask::where('company_id', $companyId)
            ->whereNull('completed_at')
            ->where('due_at', '<', now())
            ->count();

        return [
            'count' => $tasks->count(),
            'overdue_count' => $overdueCount,
            'tasks' => $tasks->map(fn (CrmTask $t): array => [
                'id' => $t->id,
                'title' => $t->title,
                'priority' => $t->priority,
                'due_at' => $t->due_at?->toIso8601String(),
                'due_label' => $t->due_at?->diffForHumans(),
                'is_overdue' => ($t->due_at !== null) && $t->due_at->isPast(),
                'channel_hint' => $t->channel_hint,
            ])->values()->all(),
        ];
    }
}
