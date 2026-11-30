<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Contracts\Ai\AiTaskContract;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppProject;
use App\Models\AppProjectStep;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Consumer Projects (docs C-04): umbrella over several bookable steps.
 * Owner-scoped CRUD plus an AI planner that turns a free-form description
 * into a short list of bookable steps.
 */
class AppProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $projects = AppProject::where('user_id', $this->actor($request)->id)
            ->with('steps.appointment:id,status,scheduled_at,company_id', 'steps.appointment.company:id,name')
            ->orderByRaw("status = 'active' desc")
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'data' => $projects->map(fn (AppProject $p): array => $this->serialize($p)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'steps' => ['array', 'max:12'],
            'steps.*.title' => ['required', 'string', 'max:120'],
        ]);

        $project = AppProject::create([
            'user_id' => $this->actor($request)->id,
            'title' => ($data['title'] ?? null),
            'description' => $data['description'] ?? null,
        ]);
        foreach (Typed::list($data['steps'] ?? null) as $i => $step) {
            $project->steps()->create(['position' => $i, 'title' => Typed::string(data_get($step, 'title'))]);
        }

        return response()->json(['data' => $this->serialize($project->load('steps'))], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->serialize($this->find($request, $id))]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $project = $this->find($request, $id);
        $data = ValidInput::of($request->all(), [
            'title' => ['sometimes', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'status' => ['sometimes', 'in:active,closed'],
        ]);
        $project->update($data);

        return response()->json(['data' => $this->serialize($project->load('steps'))]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->find($request, $id)->delete();

        return response()->json(['data' => true]);
    }

    public function addStep(Request $request, int $id): JsonResponse
    {
        $project = $this->find($request, $id);
        $data = ValidInput::of($request->all(), ['title' => ['required', 'string', 'max:120']]);

        $project->steps()->create([
            'position' => Typed::int($project->steps()->max('position'), -1) + 1,
            'title' => ($data['title'] ?? null),
        ]);

        return response()->json(['data' => $this->serialize($project->load('steps'))], 201);
    }

    public function updateStep(Request $request, int $id, int $stepId): JsonResponse
    {
        $project = $this->find($request, $id);
        $step = $project->steps()->where('id', $stepId)->firstOrFail();
        $data = ValidInput::of($request->all(), [
            'title' => ['sometimes', 'string', 'max:120'],
            'status' => ['sometimes', 'in:planned,booked,done'],
            'appointment_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        // Only link appointments that belong to the requesting consumer.
        if (array_key_exists('appointment_id', $data) && $data['appointment_id'] !== null) {
            $owned = Appointment::where('id', $data['appointment_id'])
                ->where('user_id', $this->actor($request)->id)
                ->exists();
            if (! $owned) {
                unset($data['appointment_id']);
            } elseif (($data['status'] ?? null) === null && $step->status === 'planned') {
                $data['status'] = 'booked';
            }
        }

        $step->update($data);

        return response()->json(['data' => $this->serialize($project->load('steps'))]);
    }

    public function destroyStep(Request $request, int $id, int $stepId): JsonResponse
    {
        $project = $this->find($request, $id);
        $project->steps()->where('id', $stepId)->firstOrFail()->delete();

        return response()->json(['data' => $this->serialize($project->load('steps'))]);
    }

    /**
     * AI planner: free-form goal -> 3-6 bookable home-service steps.
     * Falls back to a single step titled after the description when the
     * model is unavailable, so the wizard never dead-ends.
     */
    public function plan(Request $request, AiTaskContract $tasks): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $plan = $tasks->run(AiTaskContract::PROJECT_PLAN, ['description' => ($data['description'] ?? null)]);
        $steps = is_array($plan) && is_array($plan['steps'] ?? null) && $plan['steps'] !== [] ? $plan['steps'] : [['title' => mb_substr(Typed::string($data['description'] ?? null), 0, 120)]];
        $title = is_array($plan) ? Typed::string($plan['title'] ?? '') : '';

        return response()->json(['data' => [
            'title' => $title !== '' ? $title : mb_substr(Typed::string($data['description'] ?? null), 0, 60),
            'steps' => $steps,
        ]]);
    }

    private function find(Request $request, int $id): AppProject
    {
        return AppProject::where('user_id', $this->actor($request)->id)
            ->with('steps.appointment:id,status,scheduled_at,company_id', 'steps.appointment.company:id,name')
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(AppProject $p): array
    {
        $steps = $p->steps->map(fn (AppProjectStep $s): array => [
            'id' => $s->id,
            'title' => $s->title,
            'status' => $s->status,
            'position' => $s->position,
            'appointment' => $s->appointment !== null ? [
                'id' => $s->appointment->id,
                'status' => $s->appointment->status,
                'scheduled_at' => $s->appointment->scheduled_at?->toIso8601String(),
                'provider_name' => $s->appointment->company?->name,
            ] : null,
        ]);

        $next = $p->steps
            ->filter(fn (AppProjectStep $s): bool => $s->appointment?->scheduled_at?->isFuture() ?? false)
            ->sortBy(fn (AppProjectStep $s): ?Carbon => $s->appointment?->scheduled_at)
            ->first();

        return [
            'id' => $p->id,
            'title' => $p->title,
            'description' => $p->description,
            'status' => $p->status,
            'steps' => $steps,
            'done_count' => $p->steps->where('status', 'done')->count(),
            'total_count' => $p->steps->count(),
            'next_visit_at' => $next?->appointment?->scheduled_at?->toIso8601String(),
            'next_visit_title' => $next?->title,
            'updated_at' => $p->updated_at?->toIso8601String(),
        ];
    }
}
