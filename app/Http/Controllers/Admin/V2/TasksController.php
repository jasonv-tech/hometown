<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Http\Support\ListFilters;
use App\Models\Company;
use App\Models\CrmTask;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;

final class TasksController extends Controller
{
    public function index(Request $request): Response
    {
        $baseQuery = CrmTask::query()
            ->with(['assignee:id,first_name,last_name', 'company:id,name']);

        ListFilters::ids($baseQuery, $request, ['company_id' => 'company_id', 'assignee_id' => 'assignee_user_id']);
        ListFilters::equals($baseQuery, $request, ['priority' => 'priority']);

        if (($search = trim($request->string('search')->toString())) !== '') {
            $baseQuery->where('title', 'like', "%{$search}%");
        }

        ListFilters::dates($baseQuery, $request, 'due_at');

        // Open tasks (the board lanes)
        $openTasks = (clone $baseQuery)
            ->whereNull('completed_at')
            ->oldest('due_at')
            ->limit(200)
            ->get();

        // Completed tasks
        $completedTasks = (clone $baseQuery)
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->limit(50)
            ->get();

        $formatTask = $this->formatter();

        [$totalOpen, $overdue, $dueToday, $completedThisWeek] = $this->statsOf();

        [$assignees, $companies] = $this->filtersOf();

        return Inertia::render('tasks/index', [
            'tasks' => $openTasks->map($formatTask)->values(),
            'completed_tasks' => $completedTasks->map($formatTask)->values(),
            'stats' => [
                'total' => $totalOpen,
                'overdue' => $overdue,
                'due_today' => $dueToday,
                'completed_week' => $completedThisWeek,
            ],
            'assignees' => $assignees,
            'companies' => $companies,
            'filters' => $request->only(['company_id', 'assignee_id', 'priority', 'search', 'date_from', 'date_to']),
        ]);
    }

    /**
     * The assignees and businesses the filters list.
     *
     * @return array{Collection<int, array{id: int<0, max>, name: string}>, Collection<int, array{id: int<0, max>, name: string|null}>}
     */
    private function filtersOf(): array
    {
        // Assignees for filter dropdown
        $assigneeIds = CrmTask::whereNotNull('assignee_user_id')->distinct()->pluck('assignee_user_id');
        $assignees = User::whereIn('id', $assigneeIds)
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name'])
            ->map(fn (User $u): array => ['id' => $u->id, 'name' => trim("{$u->first_name} {$u->last_name}")]);

        // Companies for filter dropdown
        $companies = Company::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Company $c): array => ['id' => $c->id, 'name' => $c->name]);

        return [$assignees, $companies];
    }

    /**
     * How a task reads in the list.
     *
     * @return Closure(CrmTask): array{id: int<0, max>, title: string, priority: 'high'|'low'|'normal'|'urgent', due_date: string, completed_at: string|null, assignee: array{id: int<0, max>, name: string, initials: uppercase-string}|null, company: array{id: int<0, max>, name: string|null}|null, related: array{type: string, id: int<min, -1>|int<1, max>|null, label: lowercase-string&non-falsy-string&uppercase-string, url: '#'}|null, created_at: string}
     */
    private function formatter(): Closure
    {
        return function (CrmTask $task): array {
            $assignee = $task->assignee;
            $assigneeData = null;
            if ($assignee !== null) {
                $firstName = $assignee->first_name ?? '';
                $lastName = $assignee->last_name ?? '';
                $assigneeData = [
                    'id' => $assignee->id,
                    'name' => trim("{$firstName} {$lastName}"),
                    'initials' => mb_strtoupper(mb_substr($firstName, 0, 1).mb_substr($lastName, 0, 1)),
                ];
            }

            $related = null;
            if (($task->subject_type ?? '') !== '' && ($task->subject_id ?? 0) !== 0) {
                $related = [
                    'type' => class_basename((string) $task->subject_type),
                    'id' => $task->subject_id,
                    'label' => "#{$task->subject_id}",
                    // deep link can be resolved per type
                    'url' => '#',
                ];
            }

            return [
                'id' => $task->id,
                'title' => $task->title,
                'priority' => $task->priority->value ?? 'normal',
                'due_date' => $task->due_at?->toDateString() ?? now()->toDateString(),
                'completed_at' => $task->completed_at?->toIso8601String(),
                'assignee' => $assigneeData,
                'company' => $task->company !== null ? ['id' => $task->company->id, 'name' => $task->company->name] : null,
                'related' => $related,
                'created_at' => $task->created_at?->toIso8601String() ?? '',
            ];
        };
    }

    /**
     * Open, overdue, due today and done this week.
     *
     * @return array{int<0, max>, int<0, max>, int<0, max>, int<0, max>}
     */
    private function statsOf(): array
    {
        // Stats over every task, with no filter
        $now = Date::now();
        $startOfWeek = $now->copy()->startOfWeek();

        $totalOpen = CrmTask::whereNull('completed_at')->count();

        $overdue = CrmTask::whereNull('completed_at')
            ->whereNotNull('due_at')
            ->where('due_at', '<', $now)
            ->count();

        $dueToday = CrmTask::whereNull('completed_at')
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->count();

        $completedThisWeek = CrmTask::whereNotNull('completed_at')
            ->where('completed_at', '>=', $startOfWeek)
            ->count();

        return [$totalOpen, $overdue, $dueToday, $completedThisWeek];
    }
}
