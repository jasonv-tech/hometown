<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Crm\CompleteTaskAction;
use App\Actions\Crm\CreateTaskAction;
use App\Actions\Crm\SnoozeTaskAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Crm\TaskResource;
use App\Models\CrmTask;
use App\Support\Typed;
use App\Support\ValidInput;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

final class CrmTaskController extends Controller
{
    public function index(Request $request): JsonResponse|RedirectResponse|View
    {
        $user = $request->user();
        $company = $user?->companies()->first();
        if (($company === null)) {
            return redirect('/portal/contractor');
        }

        $tasks = CrmTask::where('company_id', $company->id)
            ->with('assignee')
            ->orderByRaw('completed_at IS NOT NULL, due_at ASC')
            ->get();

        $grouped = [
            'overdue' => $tasks->filter(fn (CrmTask $t): bool => ! $t->isCompleted() && $t->isOverdue())->values()->all(),
            'today' => $tasks->filter(fn (CrmTask $t): bool => ! $t->isCompleted() && ! $t->isOverdue() && $t->due_at !== null && $t->due_at->isToday())->values()->all(),
            'upcoming' => $tasks->filter(fn (CrmTask $t): bool => ! $t->isCompleted() && ! $t->isOverdue() && ($t->due_at === null || $t->due_at->isFuture()))->values()->all(),
            'completed' => $tasks->filter(fn (CrmTask $t): bool => $t->isCompleted())->values()->all(),
        ];

        $stats = [
            'overdue' => count($grouped['overdue']),
            'today' => count($grouped['today']),
            'upcoming' => count($grouped['upcoming']),
            'completed' => count($grouped['completed']),
            'total' => $tasks->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json(['tasks' => $grouped, 'stats' => $stats]);
        }

        return view('web.portal.contractor.tasks', ['grouped' => $grouped, 'stats' => $stats]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $company = $this->proCompany($request);

        $data = ValidInput::of($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_at' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'in:low,normal,high,urgent'],
            'channel_hint' => ['nullable', 'string', 'in:none,call,sms,email,visit'],
        ]);

        $task = resolve(CreateTaskAction::class)->execute([
            ...$data,
            'company_id' => $company->id,
            'creator_user_id' => $user->id,
            'assignee_user_id' => $user->id,
        ]);

        return new TaskResource($task)
            ->response()
            ->setStatusCode(201);
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $company = $user?->companies()->first();
        $task = CrmTask::where('company_id', $company?->id)->findOrFail($id);

        $task = resolve(CompleteTaskAction::class)->execute($task, $user?->id);

        return new TaskResource($task)->response();
    }

    public function snooze(Request $request, int $id): JsonResponse
    {
        Validator::validate($request->all(), ['until' => ['required', 'date', 'after:now']]);

        $user = $request->user();
        $company = $user?->companies()->first();
        $task = CrmTask::where('company_id', $company?->id)->findOrFail($id);

        $task = resolve(SnoozeTaskAction::class)->execute($task, new DateTimeImmutable(Typed::string($request->input('until'))));

        return new TaskResource($task)->response();
    }
}
