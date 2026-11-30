<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Calls\ClaimCallDraftAction;
use App\Actions\Calls\DiscardCallDraftAction;
use App\Actions\Calls\SaveCallDraftAction;
use App\Actions\Calls\UpdateCallDraftAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\V2\Calls\SaveCallDraftRequest;
use App\Http\Requests\Admin\V2\Calls\UpdateCallDraftRequest;
use App\Http\Resources\Admin\V2\Calls\CallDraftResource;
use App\Models\CallDraft;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CallDraftController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $drafts = CallDraft::where('rep_user_id', $this->actor($request)->id)
            ->latest()
            ->paginate($request->integer('per_page', 25));

        return response()->json([
            'data' => CallDraftResource::collection($drafts)->resolve(),
            'meta' => [
                'current_page' => $drafts->currentPage(),
                'last_page' => $drafts->lastPage(),
                'per_page' => $drafts->perPage(),
                'total' => $drafts->total(),
            ],
        ]);
    }

    public function show(Request $request, CallDraft $draft): JsonResponse
    {
        $this->authorizeRep($request, $draft);

        return response()->json(['data' => CallDraftResource::make($draft)->resolve()]);
    }

    public function store(SaveCallDraftRequest $request, SaveCallDraftAction $action): JsonResponse
    {
        $draft = $action->execute($this->actor($request)->id, $request->validated());

        return response()->json(['data' => CallDraftResource::make($draft)->resolve()], 201);
    }

    public function update(UpdateCallDraftRequest $request, CallDraft $draft, UpdateCallDraftAction $action): JsonResponse
    {
        $this->authorizeRep($request, $draft);
        $draft = $action->execute($draft, $this->actor($request)->id, $request->validated());

        return response()->json(['data' => CallDraftResource::make($draft)->resolve()]);
    }

    public function destroy(Request $request, CallDraft $draft, DiscardCallDraftAction $action): JsonResponse
    {
        $this->authorizeRep($request, $draft);
        $action->execute($draft, $this->actor($request)->id, Typed::stringOrNull($request->input('reason')));

        return response()->json(null, 204);
    }

    public function claim(Request $request, CallDraft $draft, ClaimCallDraftAction $action): JsonResponse
    {
        // Taking over another rep's draft requires force=true so the intent is explicit and
        // captured in the audit log (event_type=claim).
        $force = $request->boolean('force');
        if ($draft->rep_user_id !== $this->actor($request)->id && ! $force) {
            return response()->json([
                'claimed' => false,
                'locked_by' => $draft->locked_by_user_id,
                'locked_at' => $draft->locked_at?->toIso8601String(),
                'message' => 'This draft belongs to another rep. Pass force=true to take it over.',
            ], 409);
        }

        $result = $action->execute($draft, $this->actor($request)->id, $force);

        return response()->json($result);
    }

    private function authorizeRep(Request $request, CallDraft $draft): void
    {
        abort_unless(
            $draft->rep_user_id === $this->actor($request)->id || $this->actor($request)->isAdmin(),
            403,
            'Not your draft.',
        );
    }
}
